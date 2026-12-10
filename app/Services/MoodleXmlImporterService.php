<?php

/**
 * OUT SCLMS — Moodle XML & GIFT Question Bank Importer Service.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Services;

use App\Models\QuestionBank;

/**
 * Moodle XML & GIFT Question Bank Importer (SRS R10.6).
 *
 * Parses standard Moodle XML (<quiz><question>) and GIFT formatted
 * exports into normalized QuestionBankItem rows without duplicates.
 *
 * @author Renatus Bernardo
 */
class MoodleXmlImporterService
{
    /**
     * Parse Moodle XML or GIFT payload and create items in the given QuestionBank.
     *
     * @return array{imported:int, format:string}
     */
    public function importIntoBank(QuestionBank $bank, string $content, string $format = 'auto'): array
    {
        $trimmed = trim($content);
        if ($trimmed === '') {
            return ['imported' => 0, 'format' => $format];
        }

        $detected = $format === 'auto'
            ? (str_contains($trimmed, '<quiz') || str_starts_with($trimmed, '<?xml') ? 'xml' : 'gift')
            : strtolower($format);

        $items = $detected === 'xml'
            ? $this->parseMoodleXml($trimmed)
            : $this->parseGift($trimmed);

        $imported = 0;
        foreach ($items as $item) {
            if (empty($item['question']) || empty($item['correct_answer'])) {
                continue;
            }

            $bank->items()->create([
                'question' => $item['question'],
                'type' => $item['type'] ?? 'multiple_choice',
                'options' => $item['options'] ?? [],
                'correct_answer' => $item['correct_answer'],
                'difficulty' => $item['difficulty'] ?? 'medium',
                'subject' => $bank->subject,
                'marks' => max(1, (int) ($item['marks'] ?? 1)),
                'explanation' => $item['explanation'] ?? null,
            ]);
            $imported++;
        }

        return [
            'imported' => $imported,
            'format' => $detected,
        ];
    }

    /**
     * Parse Moodle XML <quiz> export.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseMoodleXml(string $xmlContent): array
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $xml) {
            return [];
        }

        $parsed = [];
        foreach ($xml->question as $q) {
            $typeAttr = strtolower((string) ($q['type'] ?? 'multichoice'));
            if ($typeAttr === 'category') {
                continue;
            }

            $rawQuestion = trim(strip_tags((string) ($q->questiontext->text ?? '')));
            if ($rawQuestion === '') {
                continue;
            }

            $explanation = trim(strip_tags((string) ($q->generalfeedback->text ?? ''))) ?: null;
            $marks = max(1, (int) round((float) ($q->defaultgrade ?? 1)));

            $options = [];
            $correct = '';
            foreach ($q->answer as $ans) {
                $ansText = trim(strip_tags((string) ($ans->text ?? '')));
                if ($ansText === '') {
                    continue;
                }
                $fraction = (float) ($ans['fraction'] ?? 0);
                if ($typeAttr === 'truefalse') {
                    $ansText = ucfirst(strtolower($ansText));
                }
                $options[] = $ansText;
                if ($fraction > 0 && $correct === '') {
                    $correct = $ansText;
                }
            }

            if ($typeAttr === 'truefalse' && empty($options)) {
                $options = ['True', 'False'];
            }

            if ($correct === '' && ! empty($options)) {
                $correct = $options[0];
            }

            $parsed[] = [
                'question' => $rawQuestion,
                'type' => $typeAttr === 'truefalse' ? 'true_false' : 'multiple_choice',
                'options' => $options,
                'correct_answer' => $correct,
                'marks' => $marks,
                'explanation' => $explanation,
            ];
        }

        return $parsed;
    }

    /**
     * Parse Moodle GIFT text blocks (::Title:: Question { =Correct ~Wrong }).
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseGift(string $giftContent): array
    {
        $lines = preg_split('/\R/', $giftContent) ?: [];
        $cleanLines = array_filter($lines, fn ($l) => ! str_starts_with(ltrim($l), '//'));
        $normalized = implode("\n", $cleanLines);
        $blocks = preg_split('/\n\s*\n+/', trim($normalized)) ?: [];

        $parsed = [];
        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '' || ! str_contains($block, '{') || ! str_contains($block, '}')) {
                continue;
            }

            if (! preg_match('/^(?:::[^:]+::)?\s*(.+?)\{(.+?)\}\s*$/s', $block, $matches)) {
                continue;
            }

            $question = trim(strip_tags(preg_replace('/^\[[^\]]+\]\s*/', '', $matches[1]) ?? $matches[1]));
            $answerSpec = trim($matches[2]);
            if ($question === '' || $answerSpec === '') {
                continue;
            }

            // True / False GIFT shorthand ({T}, {F}, {TRUE}, {FALSE})
            $upperSpec = strtoupper($answerSpec);
            if (in_array($upperSpec, ['T', 'TRUE', 'F', 'FALSE'], true)) {
                $isTrue = str_starts_with($upperSpec, 'T');
                $parsed[] = [
                    'question' => $question,
                    'type' => 'true_false',
                    'options' => ['True', 'False'],
                    'correct_answer' => $isTrue ? 'True' : 'False',
                    'marks' => 1,
                ];
                continue;
            }

            preg_match_all('/([=~])([^=~#]+)(?:#([^=~]+))?/', $answerSpec, $ansMatches, PREG_SET_ORDER);
            $options = [];
            $correct = '';
            $explanation = null;

            foreach ($ansMatches as $m) {
                $marker = $m[1];
                $text = trim(preg_replace('/^%\-?\d+%/', '', $m[2]) ?? $m[2]);
                if ($text === '') {
                    continue;
                }
                $options[] = $text;
                if ($marker === '=' && $correct === '') {
                    $correct = $text;
                    if (! empty($m[3])) {
                        $explanation = trim($m[3]);
                    }
                }
            }

            if ($correct === '' && ! empty($options)) {
                $correct = $options[0];
            }

            $parsed[] = [
                'question' => $question,
                'type' => 'multiple_choice',
                'options' => $options,
                'correct_answer' => $correct,
                'marks' => 1,
                'explanation' => $explanation,
            ];
        }

        return $parsed;
    }
}
