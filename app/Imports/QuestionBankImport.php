<?php

/**
 * OUT SCLMS — Spreadsheet (Excel / CSV) Question Bank Importer.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Imports;

use App\Models\QuestionBank;
use App\Models\QuestionBankItem;
use PhpOffice\PhpSpreadsheet\IOFactory;

class QuestionBankImport
{
    /**
     * Parse `.xlsx`, `.xls`, or `.csv` file via PhpSpreadsheet and store items into a QuestionBank.
     */
    public function importFromPath(QuestionBank $bank, string $filePath): int
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if ($rows === []) {
            return 0;
        }

        $imported = 0;
        foreach ($rows as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }

            if ($idx === 0) {
                $firstCell = strtolower(trim((string) ($row[0] ?? '')));
                if (in_array($firstCell, ['question', 'question_text', 'prompt', 'title'], true)) {
                    continue;
                }
            }

            if ($this->createItemFromRow($bank, $row)) {
                $imported++;
            }
        }

        return $imported;
    }

    /**
     * Normalize and persist a single spreadsheet/CSV row into QuestionBankItem.
     *
     * Expected column layout:
     * 0: question, 1: option_a, 2: option_b, 3: option_c, 4: option_d,
     * 5: correct_answer (A/B/C/D, 0-3, or text), 6: difficulty, 7: subject, 8: explanation, 9: type, 10: marks
     *
     * @param  array<int, mixed>  $row
     */
    public function createItemFromRow(QuestionBank $bank, array $row): bool
    {
        $questionText = trim((string) ($row[0] ?? ''));
        if ($questionText === '') {
            return false;
        }

        $options = array_values(array_filter([
            trim((string) ($row[1] ?? '')),
            trim((string) ($row[2] ?? '')),
            trim((string) ($row[3] ?? '')),
            trim((string) ($row[4] ?? '')),
        ], static fn ($v) => $v !== ''));

        $rawCorrect = trim((string) ($row[5] ?? ($options[0] ?? '')));
        $letterMap = ['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3];
        $lowerCorrect = strtolower($rawCorrect);
        if (isset($letterMap[$lowerCorrect]) && isset($options[$letterMap[$lowerCorrect]])) {
            $rawCorrect = $options[$letterMap[$lowerCorrect]];
        } elseif (is_numeric($rawCorrect) && isset($options[(int) $rawCorrect])) {
            $rawCorrect = $options[(int) $rawCorrect];
        }

        $difficulty = strtolower(trim((string) ($row[6] ?? 'medium')));
        if (! in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            $difficulty = 'medium';
        }

        $subject = trim((string) ($row[7] ?? '')) ?: $bank->subject;
        $explanation = trim((string) ($row[8] ?? '')) ?: null;

        $rawType = strtolower(trim((string) ($row[9] ?? '')));
        $type = match ($rawType) {
            'true_false', 'true-false', 'truefalse' => 'true_false',
            'short_answer', 'short-answer', 'shortanswer' => 'short_answer',
            'matching' => 'matching',
            'essay' => 'essay',
            default => (count($options) === 2 && in_array(strtolower($options[0]), ['true', 'yes'], true)) ? 'true_false' : 'multiple_choice',
        };

        $marks = max(1, (int) ($row[10] ?? 1));

        QuestionBankItem::create([
            'question_bank_id' => $bank->id,
            'question' => $questionText,
            'type' => $type,
            'options' => $options,
            'correct_answer' => $rawCorrect,
            'difficulty' => $difficulty,
            'subject' => $subject,
            'marks' => $marks,
            'explanation' => $explanation,
        ]);

        return true;
    }
}
