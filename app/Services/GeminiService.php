<?php

namespace App\Services;

use App\Services\SettingsRepository;
use Illuminate\Support\Facades\Log;

/**
 * Backward-compatible AI service facade delegating all requests to WolinetAiService.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */
class GeminiService
{
    protected $settings;
    protected WolinetAiService $wolinetAi;

    /**
     * Initialize dependencies for this class.
     */
    public function __construct(SettingsRepository $settings, ?WolinetAiService $wolinetAi = null)
    {
        $this->settings = $settings;
        $this->wolinetAi = $wolinetAi ?? app(WolinetAiService::class);
    }

    /**
     * Generate chat/text content using Wolinet AI.
     */
    public function generateContent(string $prompt, iterable $history = [])
    {
        if (! $this->wolinetAi->isConfigured()) {
            Log::warning('Wolinet AI API key is not configured.');
            return 'AI configuration is missing. Please contact the administrator.';
        }

        $result = $this->wolinetAi->generateText(
            $prompt,
            $history,
            'You are the LMS OUT Academic AI Assistant for The Open University of Tanzania (OUT). Be accurate, helpful, and encouraging.'
        );

        if ($result['ok'] ?? false) {
            return (string) $result['content'];
        }

        return 'I am currently unable to reach Wolinet AI. Please try again later.';
    }

    /**
     * Request structured JSON from Wolinet AI with zero silent dummy template fallbacks.
     */
    public function generateJson(string $prompt, ?callable $fallbackBuilder = null, int $maxOutputTokens = 4096): array
    {
        if (! $this->wolinetAi->isConfigured()) {
            return [
                'ok' => false,
                'status' => 422,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'data' => null,
                'error' => 'Wolinet AI API key is not configured. Please add your API key in Admin Settings → AI Settings.',
            ];
        }

        $parsed = $this->wolinetAi->generateJson($prompt, $maxOutputTokens);
        if (is_array($parsed) && $parsed !== []) {
            return [
                'ok' => true,
                'status' => 200,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'data' => $parsed,
                'error' => null,
            ];
        }

        return [
            'ok' => false,
            'status' => 502,
            'source' => WolinetAiService::PROVIDER_WOLINET,
            'data' => null,
            'error' => 'Wolinet AI could not return a valid structured response. Please check your AI configuration and try again.',
        ];
    }

    /**
     * Detect whether the live course title, prompt, or explicit language requests Swahili vs English (or another language).
     */
    protected function resolveLanguageDirective(string $primaryText, ?string $explicitLanguage = null): string
    {
        $langTrimmed = trim((string) $explicitLanguage);
        $langLower = mb_strtolower($langTrimmed);

        if ($langLower !== '' && (str_contains($langLower, 'swahili') || str_contains($langLower, 'kiswahili'))) {
            return 'Write ALL generated copy in fluent, academic, natural Kiswahili (Swahili).';
        }

        // Heuristic detection for Swahili titles/prompts when explicit language is missing or defaulted to English.
        $padded = ' ' . mb_strtolower($primaryText) . ' ';
        $swahiliMarkers = [
            ' kwa ', ' ya ', ' na ', ' wa ', ' za ', ' katika ', ' misingi ', ' mafunzo ', ' ujuzi ',
            ' elimu ', ' biashara ', ' kilimo ', ' afya ', ' tehama ', ' usimamizi ', ' ufundi ',
            ' sheria ', ' hisabati ', ' kiswahili ', ' uhasibu ', ' utafiti ', ' jamii ', ' maendeleo ',
            ' ujenzi ', ' sayansi ', ' uchumi ',
        ];
        $hits = 0;
        foreach ($swahiliMarkers as $marker) {
            if (str_contains($padded, $marker)) {
                $hits++;
            }
        }

        if ($hits >= 2 || ($hits >= 1 && ($langTrimmed === '' || str_contains($langLower, 'sw')))) {
            return 'The course title/prompt is in Kiswahili. Write ALL generated text naturally in fluent academic Kiswahili (Swahili), NOT English.';
        }

        if ($langTrimmed !== '' && ! str_contains($langLower, 'english')) {
            return "Write ALL generated copy in {$langTrimmed} matching the course language.";
        }

        return 'Write ALL generated copy in clear, engaging academic English matching the subject domain.';
    }

    /**
     * Format full live course context block for prompts across course description, prompt suggestions, and AI Studio.
     */
    protected function formatLiveCourseContext(string $title, array $context = []): string
    {
        $lines = ['Course Title: ' . ($title !== '' ? $title : 'Untitled Course')];

        if (! empty($context['category'])) {
            $lines[] = 'Category: ' . trim((string) $context['category']);
        }
        if (! empty($context['subcategory'])) {
            $lines[] = 'Subcategory: ' . trim((string) $context['subcategory']);
        }
        if (! empty($context['language'])) {
            $lines[] = 'Language: ' . trim((string) $context['language']);
        }
        if (! empty($context['difficulty'])) {
            $lines[] = 'Difficulty Level: ' . trim((string) $context['difficulty']);
        }

        $topics = $context['topics'] ?? [];
        if (is_array($topics) && $topics !== []) {
            $topicSummary = [];
            foreach (array_slice($topics, 0, 12) as $t) {
                if (is_string($t) && trim($t) !== '') {
                    $topicSummary[] = trim($t);
                } elseif (is_array($t) && ! empty($t['title'])) {
                    $lessons = array_filter(array_map(
                        static fn ($l) => is_array($l) ? trim((string) ($l['title'] ?? '')) : trim((string) $l),
                        is_array($t['lessons'] ?? null) ? $t['lessons'] : []
                    ));
                    $lessonPart = $lessons !== [] ? ' (' . implode(', ', array_slice($lessons, 0, 4)) . ')' : '';
                    $topicSummary[] = trim((string) $t['title']) . $lessonPart;
                }
            }
            if ($topicSummary !== []) {
                $lines[] = 'Existing Modules/Topics: ' . implode(' | ', $topicSummary);
            }
        }

        $existingNotes = trim(strip_tags((string) ($context['existing_notes'] ?? '')));
        if ($existingNotes !== '') {
            $lines[] = 'Instructor Existing Draft Notes: ' . mb_substr($existingNotes, 0, 1200);
        }

        return implode("\n", $lines);
    }

    /**
     * Title-, context-, and language-aware course description generator (never returns boilerplate templates).
     */
    public function generateCourseDescription(string $title, array $context = []): array
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            return [
                'ok' => false,
                'status' => 422,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'description' => null,
                'error' => 'Course title is required before generating a description.',
            ];
        }

        if (! $this->wolinetAi->isConfigured()) {
            return [
                'ok' => false,
                'status' => 422,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'description' => null,
                'error' => 'Wolinet AI API key is not configured. Please set WOLINET_API_KEY in Admin Settings → AI Settings.',
            ];
        }

        $languageDirective = $this->resolveLanguageDirective($cleanTitle, $context['language'] ?? null);
        $contextBlock = $this->formatLiveCourseContext($cleanTitle, $context);

        $prompt = "Analyze the exact subject domain and live course metadata below and write a bespoke, topic-specific university course description.\n\n"
            . "{$contextBlock}\n\n"
            . "Requirements:\n"
            . "1. {$languageDirective}\n"
            . "2. Reflect the concrete discipline, tools, concepts, modules, and learner audience implied by the Course Title, Category, Subcategory, Difficulty, and any existing Modules/Notes.\n"
            . "3. STRICTLY FORBIDDEN: boilerplate templates, generic filler phrases (such as 'designed for learners who want clear academic frameworks' or placeholder text), or markdown fences.\n"
            . "4. Return ONLY clean semantic HTML ready for a rich editor using <h2>, <p>, and <ul><li> tags covering Overview, Key Learning Outcomes, and Who Should Enroll.";

        $result = $this->wolinetAi->generateText(
            $prompt,
            [],
            'You are an academic curriculum writer for OUT LMS Academic AI powered by Wolinet AI. Output ONLY clean topic-specific HTML without markdown code fences or meta commentary.',
            ['temperature' => 0.45, 'max_tokens' => 1400]
        );

        if (! ($result['ok'] ?? false) || trim((string) ($result['content'] ?? '')) === '') {
            return [
                'ok' => false,
                'status' => 502,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'description' => null,
                'error' => (string) ($result['error'] ?? 'Wolinet AI is currently unavailable. Please try again later.'),
            ];
        }

        $html = preg_replace('/^```(?:html)?\s*|\s*```$/mi', '', trim((string) $result['content']));
        $html = trim((string) $html);

        if ($html === '') {
            return [
                'ok' => false,
                'status' => 502,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'description' => null,
                'error' => 'Wolinet AI returned an empty course description.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'source' => WolinetAiService::PROVIDER_WOLINET,
            'description' => $html,
            'error' => null,
        ];
    }

    /**
     * Suggest 3 tailored, ready-to-run curriculum prompt pills from a course title & live context (zero templates).
     */
    public function suggestCoursePrompts(string $title, array $context = []): array
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            return [
                'ok' => false,
                'status' => 422,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'suggestions' => [],
                'error' => 'Course title is required to generate prompt suggestions.',
            ];
        }

        $languageDirective = $this->resolveLanguageDirective($cleanTitle, $context['language'] ?? null);
        $contextBlock = $this->formatLiveCourseContext($cleanTitle, $context);

        $aiPrompt = "For the university/professional course below, generate 3 domain-specific curriculum prompt ideas.\n\n"
            . "{$contextBlock}\n\n"
            . "{$languageDirective}\n"
            . "Return ONLY valid JSON: { \"suggestions\": [ "
            . "{ \"label\": string, \"badge\": string, \"prompt\": string } "
            . "] } (exactly 3 tailored items covering Bootcamp/Applied, Academic/Research, and Self-Paced Certification angles). Each prompt (45-85 words) must reference specific topics and skills for \"{$cleanTitle}\" rather than generic filler.";

        $result = $this->generateJson($aiPrompt, null, 1400);
        if (! ($result['ok'] ?? false)) {
            return [
                'ok' => false,
                'status' => $result['status'] ?? 502,
                'source' => $result['source'] ?? WolinetAiService::PROVIDER_WOLINET,
                'suggestions' => [],
                'error' => $result['error'] ?? 'Unable to generate prompt suggestions from Wolinet AI.',
            ];
        }

        $suggestions = $result['data']['suggestions'] ?? [];
        if (! is_array($suggestions) || $suggestions === []) {
            return [
                'ok' => false,
                'status' => 502,
                'source' => $result['source'],
                'suggestions' => [],
                'error' => 'Wolinet AI did not return any prompt suggestions.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'source' => $result['source'],
            'suggestions' => array_slice($suggestions, 0, 3),
            'error' => null,
        ];
    }

    /**
     * AI Course Builder: one prompt drafts complete course metadata, curriculum, rich lessons, H5P activities, quizzes, assignments, rules, and FAQs (zero templates).
     */
    public function draftFullCourse(string $prompt, ?string $documentText = null, array $context = []): array
    {
        $topic = trim($prompt);
        if ($topic === '') {
            return [
                'ok' => false,
                'status' => 422,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'data' => null,
                'error' => 'A course prompt is required for AI Course Builder.',
            ];
        }

        $languageDirective = $this->resolveLanguageDirective(
            trim(($context['title'] ?? '') . ' ' . $topic),
            $context['language'] ?? null
        );
        $contextDetails = $this->formatLiveCourseContext((string) ($context['title'] ?? $topic), $context);

        $docSnippet = $documentText ? "\n\nReference document excerpt:\n" . mb_substr(trim($documentText), 0, 6000) : '';
        $urlSnippet = ! empty($context['reference_excerpt'])
            ? "\n\nReference URL notes:\n" . mb_substr(trim((string) $context['reference_excerpt']), 0, 4000)
            : '';

        $aiPrompt = "You are an expert university curriculum architect.\n"
            . "{$languageDirective}\n"
            . "Live Course Context:\n{$contextDetails}{$docSnippet}{$urlSnippet}\n\n"
            . "Avoid generic boilerplate and tailor every module, lesson, quiz question, rubric criterion, and FAQ strictly to the request subject. Return ONLY a valid JSON object with keys: "
            . "title (string), subtitle (string), description (string, 2-3 rich HTML paragraphs including a compact <table> summary of outcomes), "
            . "difficulty (one of: beginner, intermediate, advanced), duration_label (string), "
            . "outcomes (array of 5 learning objectives), requirements (array of 3 prerequisite strings), "
            . "seo_title (string), seo_description (string), seo_tags (comma-separated string), "
            . "marketing_copy (object with email and social strings), "
            . "faqs (array of 4 objects with question and answer strings), "
            . "topics (array of 3-4 module objects, each with title, description, xp_points (int), unlock_after_previous (bool), unlock_min_score (int), "
            . "lessons: array of 2-3 objects with title, lesson_type ('rich_page'|'interactive'|'checklist'), duration_minutes (int), is_preview (bool), content_text (rich HTML including a clean <table> or checklist), interactive_config (object nullable, e.g. {\"activity_type\":\"flashcards\",\"cards\":[{\"front\":string,\"back\":string}]}), "
            . "quizzes: array of 1 quiz object with title, description, passing_score (int 60-80), time_limit (int 15), questions: array of 3 objects with question, type ('multiple-choice'|'true-false'|'short-answer'), options (array of 2-4 strings), correct_answer (int 0-3), correct_answer_text (string nullable), explanation (string), "
            . "assignments: array of 1 assignment object with title, description, instructions, max_score (int 100), rubric (array of {criterion, points, description})). "
            . "Request: {$topic}";

        return $this->generateJson($aiPrompt, null, 6000);
    }

    /**
     * AI Studio: generate topic-specific artifacts for curriculum, lessons, quizzes, assignments, FAQs, bundles, or marketing copy (zero templates).
     */
    public function generateStudioContent(string $mode, string $prompt, array $context = []): array
    {
        $topic = trim($prompt) ?: trim((string) ($context['course_title'] ?? ''));
        if ($topic === '') {
            return [
                'ok' => false,
                'status' => 422,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'data' => null,
                'error' => 'A topic or prompt is required for AI Studio generation.',
            ];
        }

        $languageDirective = $this->resolveLanguageDirective(
            trim((string) ($context['course_title'] ?? '') . ' ' . $topic),
            $context['language'] ?? null
        );
        $docText = $context['document_text'] ?? null;
        $docPart = $docText ? "\n\nUploaded Document Content:\n" . mb_substr($docText, 0, 6000) : '';
        $contextBlock = $this->formatLiveCourseContext((string) ($context['course_title'] ?? $topic), $context);

        $instructions = match ($mode) {
            'outline' => 'Return JSON { "topics": [ { "title": string, "description": string, "lessons": [ { "title": string, "duration_minutes": int, "is_preview": bool } ] } ] }.',
            'lesson_text' => 'Return JSON { "title": string, "content_text": string (rich HTML), "key_takeaways": [string] }.',
            'quiz_questions' => 'Return JSON { "questions": [ { "question_text": string, "type": "multiple_choice", "options": [string, string, string, string], "correct_index": int, "explanation": string, "difficulty": "easy|medium|hard" } ] } with 5 questions.',
            'assignment_rubric' => 'Return JSON { "title": string, "description": string, "accepted_submission_types": ["file","text","url"], "max_points": 100, "rubric": [ { "criterion": string, "points": int, "description": string } ] }.',
            'faqs' => 'Return JSON { "faqs": [ { "question": string, "answer": string } ] } with 5 items.',
            'marketing_copy' => 'Return JSON { "titles": [string, string, string], "seo_title": string, "seo_description": string, "seo_tags": string, "email": string, "social": string }.',
            'additional_bundle' => 'Return JSON { "tags": string, "seo_title": string, "seo_description": string, "seo_tags": string, "requirements": [string, string, string], "objectives": [string, string, string, string, string], "faqs": [ { "question": string, "answer": string } ] } tailored strictly to this subject.',
            default => 'Return JSON { "text": string }.',
        };

        $fullPrompt = "AI Studio Mode: {$mode}.\n{$languageDirective}\n{$contextBlock}\n{$instructions}\nAvoid boilerplate filler text.\nTopic/Prompt: {$topic}{$docPart}";

        return $this->generateJson($fullPrompt, null, 3500);
    }
}
