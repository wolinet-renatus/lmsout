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
            'You are the SCLMS Academic AI Assistant for The Open University of Tanzania (OUT). Be accurate, helpful, and encouraging.'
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

        $detail = method_exists($this->wolinetAi, 'getLastJsonError')
            ? $this->wolinetAi->getLastJsonError()
            : null;

        return [
            'ok' => false,
            'status' => 502,
            'source' => WolinetAiService::PROVIDER_WOLINET,
            'data' => null,
            'error' => $detail ?: 'Wolinet AI could not return a valid structured response. Please check your AI configuration and try again.',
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
            'You are an academic curriculum writer for SCLMS Academic AI powered by Wolinet AI. Output ONLY clean topic-specific HTML without markdown code fences or meta commentary.',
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
        $explicitTitle = trim((string) ($context['title'] ?? ''));
        if ($topic === '' && $explicitTitle === '') {
            return [
                'ok' => false,
                'status' => 422,
                'source' => WolinetAiService::PROVIDER_WOLINET,
                'data' => null,
                'error' => 'A course title or prompt is required for AI Course Builder.',
            ];
        }
        if ($topic === '') {
            $topic = $explicitTitle;
        }

        $languageDirective = $this->resolveLanguageDirective(
            trim($explicitTitle . ' ' . $topic),
            $context['language'] ?? null
        );
        $contextDetails = $this->formatLiveCourseContext($explicitTitle !== '' ? $explicitTitle : $topic, $context);

        $docSnippet = $documentText ? "\n\nReference document excerpt:\n" . mb_substr(trim($documentText), 0, 5000) : '';
        $urlSnippet = ! empty($context['reference_excerpt'])
            ? "\n\nReference URL notes:\n" . mb_substr(trim((string) $context['reference_excerpt']), 0, 3500)
            : '';

        $titleRule = $explicitTitle !== ''
            ? "Keep the exact subject and spirit of the Course Title \"{$explicitTitle}\" (you may refine grammar slightly, but NEVER change the subject domain)."
            : 'Derive a sharp, specific, university-grade Course Title directly from the request.';

        $intelligenceRules = implode("\n", [
            'DOMAIN INTELLIGENCE, OUT/IEMT MODULE->SUB-TOPIC ARCHITECTURE & ANTI-TEMPLATE RULES (MANDATORY):',
            "1. {$titleRule}",
            '2. Deeply analyze the exact subject domain (e.g., digital literacy, agriculture, law, medicine, accounting, software engineering, Kiswahili literature, nursing, electrical engineering, business, etc.) and use authentic terminology, real-world standards, tools, frameworks, formulas, case studies, and Tanzanian/East African context where appropriate.',
            '3. FOLLOW THE OFFICIAL OUT/IEMT CURRICULUM HIERARCHY: Every module title MUST use "Module N: <Specific Domain Title>" and every core lesson MUST use "Sub-Topic N.M: <Specific Concept Title>".',
            '4. STRICTLY FORBIDDEN generic filler titles or boilerplate such as "Module 1: Introduction", "Core Concepts", "Fundamentals Overview", "Advanced Topics", "Lesson 1: Basics", or placeholder sentences like "In this lesson you will learn...". Every module title, sub-topic title, interactive activity, quiz question, assignment prompt, and FAQ MUST name concrete subject-matter concepts from this exact course.',
            '5. BLEND ALL INTERACTIVE MOODLE-BACKED LEARNING FORMATS ACROSS MODULES: Each module must combine teachable "rich_page" sub-topics (structured HTML with Learning Outcomes, real examples, and Key Terms) PLUS at least 2 interactive activities chosen from: "interactive" (flashcards/matching game), "table" (editable comparison/data matrix), "board" (3-column collaborative strategy board), "forum" (applied class discussion prompt), and "checklist" (practical competency checklist). Across the full course, include flashcards, a data table, a discussion forum, a skills checklist, practical rubric assignments, and multi-type quizzes.',
            '6. Every quiz question must test real domain knowledge with plausible distractors and a clear technical explanation — mix "multiple-choice", "true-false", and "short-answer" items.',
        ]);

        $schemaSpec = 'Return ONLY one valid JSON object with exact keys: '
            . 'title (string), subtitle (string), description (string, 2-3 rich HTML paragraphs), '
            . 'difficulty ("beginner"|"intermediate"|"advanced"), duration_label (string, e.g. "6 Weeks • Self-Paced"), '
            . 'outcomes (array of 5 concrete, measurable learning objectives), requirements (array of 3 specific prerequisites), '
            . 'seo_title (string), seo_description (string, <=155 chars), seo_tags (comma-separated domain keywords), '
            . 'marketing_copy (object with email and social strings), '
            . 'faqs (array of 4 objects {question, answer} specific to this course), '
            . 'topics (array of 3-4 module objects titled "Module 1: ...", "Module 2: ...", each with: title, description, xp_points (int), unlock_after_previous (bool), unlock_min_score (int), '
            . 'lessons: array of 4-5 objects {title (e.g. "Sub-Topic 1.1: ...", "Interactive Game: ...", "Data Table: ...", "Discussion Forum: ...", "Practical Checklist: ..."), lesson_type ("rich_page"|"interactive"|"table"|"board"|"forum"|"checklist"), duration_minutes (int), is_preview (bool), content_text (teachable HTML for rich_page, short intro for interactive types), interactive_config (null for rich_page, OR {"activity_type":"flashcards","cards":[{"front":string,"back":string}]} for interactive, OR {"activity_type":"table","columns":[string,...],"rows":[[string,...]]} for table, OR {"activity_type":"board","columns":[string,string,string],"notes":[{"column":string,"text":string}]} for board, OR {"activity_type":"forum","prompt":string} for forum, OR {"activity_type":"checklist","items":[string,...]} for checklist)}, '
            . 'quizzes: array of 1 quiz object {title, description, passing_score (int 60-80), time_limit (int 15), questions: array of 3 objects {question, type ("multiple-choice"|"true-false"|"short-answer"), options (array of 2-4 strings), correct_answer (int 0-3), correct_answer_text (string or null), explanation (string)}}, '
            . 'assignments: array of 1 object {title, description, instructions, max_score (int 100), rubric (array of {criterion, points, description})}).';

        $aiPrompt = "You are a senior subject-matter professor and curriculum architect at The Open University of Tanzania.\n"
            . "{$languageDirective}\n\n"
            . "{$intelligenceRules}\n\n"
            . "Live Course Context:\n{$contextDetails}{$docSnippet}{$urlSnippet}\n\n"
            . "{$schemaSpec}\n\n"
            . "Course Request: {$topic}";

        $result = $this->generateJson($aiPrompt, null, 6500);

        // Automatic compact retry if the first full payload was truncated/malformed JSON
        if (! ($result['ok'] ?? false) && $this->wolinetAi->isConfigured()) {
            $compactPrompt = "You are a senior subject-matter professor. {$languageDirective}\n"
                . "{$intelligenceRules}\n"
                . "Live Course Context:\n{$contextDetails}\n"
                . "Produce a concise, 100% valid JSON object (3 modules, 2 lessons per module, 1 quiz with 2 questions per module, 1 assignment per module, 3 FAQs) using the exact schema: "
                . "title, subtitle, description (HTML), difficulty, duration_label, outcomes (4), requirements (3), seo_title, seo_description, seo_tags, marketing_copy {email, social}, faqs [{question, answer}], "
                . "topics [{title, description, xp_points, unlock_after_previous, unlock_min_score, lessons [{title, lesson_type, duration_minutes, is_preview, content_text, interactive_config}], quizzes [{title, description, passing_score, time_limit, questions [{question, type, options, correct_answer, correct_answer_text, explanation}]}], assignments [{title, description, instructions, max_score, rubric [{criterion, points, description}]}]}].\n"
                . "Course Request: {$topic}";

            $retry = $this->generateJson($compactPrompt, null, 4500);
            if ($retry['ok'] ?? false) {
                return $retry;
            }
        }

        return $result;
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
