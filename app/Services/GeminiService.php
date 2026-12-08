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
     * Request structured JSON from Wolinet AI, falling back to a deterministic draft when unconfigured or offline.
     */
    public function generateJson(string $prompt, callable $fallbackBuilder, int $maxOutputTokens = 4096): array
    {
        if ($this->wolinetAi->isConfigured()) {
            $parsed = $this->wolinetAi->generateJson($prompt, $maxOutputTokens);
            if (is_array($parsed)) {
                return [
                    'source' => WolinetAiService::PROVIDER_WOLINET,
                    'data' => $parsed,
                ];
            }
        }

        return ['source' => 'template', 'data' => $fallbackBuilder()];
    }

    /**
     * Suggest 3 tailored, ready-to-run curriculum prompt pills from a course title & context.
     */
    public function suggestCoursePrompts(string $title, array $context = []): array
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            return ['source' => 'template', 'suggestions' => []];
        }

        $category = trim((string) ($context['category'] ?? ''));
        $difficulty = trim((string) ($context['difficulty'] ?? 'intermediate'));
        $metaHint = trim(($category !== '' ? "Category: {$category}. " : '') . "Target level: {$difficulty}.");

        $aiPrompt = "For the university/professional course titled \"{$cleanTitle}\" ({$metaHint}), return ONLY valid JSON: "
            . "{ \"suggestions\": [ "
            . "{ \"label\": \"4-Week Practical Bootcamp\", \"badge\": \"Bootcamp\", \"prompt\": string }, "
            . "{ \"label\": \"Academic Semester + Labs\", \"badge\": \"Academic\", \"prompt\": string }, "
            . "{ \"label\": \"Self-Paced Certification\", \"badge\": \"Certification\", \"prompt\": string } "
            . "] }. Each prompt (45-85 words) must specify target learners, weekly modules, hands-on labs/tables, H5P interactive flashcards/drag-drop, auto-graded quizzes, and a rubric-graded capstone.";

        $result = $this->generateJson($aiPrompt, function () use ($cleanTitle, $category, $difficulty) {
            $domainNote = $category !== '' ? " in {$category}" : '';
            return [
                'suggestions' => [
                    [
                        'label' => '4-Week Practical Bootcamp',
                        'badge' => 'Hands-On',
                        'prompt' => "Build a complete 4-week {$difficulty} applied bootcamp on \"{$cleanTitle}\"{$domainNote} with 4 modules, concise rich-text lessons with comparison tables, interactive flashcard and drag-and-drop drills, weekly auto-graded quizzes, discussion prompts, and a rubric-graded capstone project.",
                    ],
                    [
                        'label' => 'Academic Semester + Labs',
                        'badge' => 'University',
                        'prompt' => "Design a structured 6-module academic course for \"{$cleanTitle}\"{$domainNote} combining foundational theory, guided lab worksheets, collaborative data table exercises, progressive module unlock checkpoints (70% quiz threshold), peer discussion forums, and a comprehensive final assessment.",
                    ],
                    [
                        'label' => 'Self-Paced Certification',
                        'badge' => 'Career Track',
                        'prompt' => "Create a self-paced certification track for \"{$cleanTitle}\"{$domainNote} at {$difficulty} level with outcome-focused modules, study checklists, interactive scenario activities, randomized multi-format mastery quizzes (MCQ, matching, short answer), downloadable templates, and final verification project.",
                    ],
                ],
            ];
        }, 1200);

        $suggestions = $result['data']['suggestions'] ?? [];

        return [
            'source' => $result['source'],
            'suggestions' => array_slice(is_array($suggestions) ? $suggestions : [], 0, 3),
        ];
    }

    /**
     * AI Course Builder: one prompt drafts complete course metadata, curriculum, rich lessons, H5P activities, quizzes, assignments, rules, and FAQs.
     */
    public function draftFullCourse(string $prompt, ?string $documentText = null, array $context = []): array
    {
        $topic = trim($prompt) ?: 'Modern Practical Mastery';
        $docSnippet = $documentText ? "\n\nReference document excerpt:\n" . mb_substr(trim($documentText), 0, 6000) : '';
        $urlSnippet = ! empty($context['reference_excerpt'])
            ? "\n\nReference URL notes:\n" . mb_substr(trim((string) $context['reference_excerpt']), 0, 4000)
            : '';

        $aiPrompt = "You are an expert university curriculum architect. Based on the following request{$docSnippet}{$urlSnippet}, return ONLY a valid JSON object with keys: "
            . "title (string), subtitle (string), description (string, 2-3 rich HTML paragraphs including a compact <table> summary of outcomes), "
            . "difficulty (one of: beginner, intermediate, advanced), duration_label (string, e.g. '4 Weeks • Self-Paced'), "
            . "outcomes (array of 5 learning objectives), requirements (array of 3 prerequisite strings), "
            . "seo_title (string), seo_description (string), seo_tags (comma-separated string), "
            . "marketing_copy (object with email and social strings), "
            . "faqs (array of 4 objects with question and answer strings), "
            . "topics (array of 3-4 module objects, each with title, description, xp_points (int), unlock_after_previous (bool), unlock_min_score (int), "
            . "lessons: array of 2-3 objects with title, lesson_type ('rich_page'|'interactive'|'checklist'), duration_minutes (int), is_preview (bool), content_text (rich HTML including a clean <table> or checklist), interactive_config (object nullable, e.g. {\"activity_type\":\"flashcards\",\"cards\":[{\"front\":string,\"back\":string}]}), "
            . "quizzes: array of 1 quiz object with title, description, passing_score (int 60-80), time_limit (int 15), questions: array of 3 objects with question, type ('multiple-choice'|'true-false'|'short-answer'), options (array of 2-4 strings), correct_answer (int 0-3), correct_answer_text (string nullable), explanation (string), "
            . "assignments: array of 1 assignment object with title, description, instructions, max_score (int 100), rubric (array of {criterion, points, description})). "
            . "Request: {$topic}";

        return $this->generateJson($aiPrompt, function () use ($topic, $documentText) {
            $cleanTitle = ucwords(mb_substr($topic, 0, 72));
            $excerpt = $documentText ? ' Built from your uploaded reference material.' : '';
            return [
                'title' => $cleanTitle,
                'subtitle' => "A structured, hands-on program on {$cleanTitle} from fundamentals to real-world execution.",
                'description' => "<p>Master <strong>{$cleanTitle}</strong> with step-by-step lessons, guided practice, assessments, and measurable checkpoints.{$excerpt}</p><p>Designed for learners who want clear academic frameworks, practical templates, and immediate application.</p>",
                'difficulty' => 'intermediate',
                'duration_label' => '4 Weeks • Self-Paced',
                'outcomes' => [
                    "Explain core principles and architecture behind {$cleanTitle}",
                    'Apply structured workflows to solve real-world scenarios',
                    'Evaluate trade-offs, troubleshoot bottlenecks, and verify quality',
                    'Build and present a complete capstone deliverable',
                    'Demonstrate mastery through module quizzes and graded assignments',
                ],
                'requirements' => [
                    'Basic computer literacy and willingness to practice',
                    'Internet access for interactive modules and assessments',
                    'No prior advanced experience required; fundamentals are covered in Module 1',
                ],
                'seo_title' => "{$cleanTitle} — Complete Course & Practical Guide",
                'seo_description' => "Learn {$cleanTitle} with structured modules, quizzes, assignments, and practical outcomes.",
                'seo_tags' => strtolower(implode(', ', array_slice(preg_split('/\s+/', preg_replace('/[^a-zA-Z0-9\s]/', '', $cleanTitle)), 0, 6))) . ', online course, certification',
                'marketing_copy' => [
                    'email' => "Subject: New Course Open — {$cleanTitle}\n\nReady to master {$cleanTitle}? Enroll today for step-by-step modules, hands-on assignments, quizzes, and verified progress.",
                    'social' => "Launch alert: {$cleanTitle} is now live with interactive lessons, quizzes, and practical projects. Start Module 1 free preview today!",
                ],
                'faqs' => [
                    ['question' => "Who is {$cleanTitle} designed for?", 'answer' => 'Students and practitioners seeking structured mastery from fundamentals to applied project work.'],
                    ['question' => 'Are quizzes and assignments included?', 'answer' => 'Yes. Each module includes knowledge-check quizzes and hands-on assignments with clear grading instructions.'],
                    ['question' => 'Do I receive a certificate upon completion?', 'answer' => 'Yes, completing all modules and passing required assessments unlocks your verified LMS OUT certificate.'],
                    ['question' => 'Can I study at my own pace?', 'answer' => 'Yes, all lessons and study materials remain accessible anytime across desktop and mobile devices.'],
                ],
                'topics' => [
                    [
                        'title' => 'Module 1: Foundations & Core Mental Models',
                        'description' => 'Establish terminology, setup, and core principles.',
                        'lessons' => [
                            ['title' => "Welcome & Roadmap for {$cleanTitle}", 'duration_minutes' => 8, 'is_preview' => true, 'content_text' => '<p>Course overview, learning milestones, and how to get the most from each module.</p>'],
                            ['title' => 'Core Concepts & Key Terminology', 'duration_minutes' => 14, 'is_preview' => false, 'content_text' => '<p>Essential definitions and foundational patterns.</p>'],
                        ],
                        'quizzes' => [
                            [
                                'title' => 'Module 1 Foundations Quiz',
                                'description' => 'Verify your grasp of core definitions and principles.',
                                'passing_score' => 70,
                                'time_limit' => 15,
                                'questions' => [
                                    [
                                        'question' => "What is the primary goal of Module 1 in {$cleanTitle}?",
                                        'type' => 'multiple-choice',
                                        'options' => ['Establish core foundations and terminology', 'Skip directly to final grading', 'Avoid structured practice', 'Ignore prerequisites'],
                                        'correct_answer' => 0,
                                    ],
                                    [
                                        'question' => 'Which study approach produces the strongest mastery outcomes?',
                                        'type' => 'multiple-choice',
                                        'options' => ['Combining lesson review with practical exercises', 'Memorizing headings without practice', 'Skipping module checkpoints', 'Studying without clear objectives'],
                                        'correct_answer' => 0,
                                    ],
                                ],
                            ],
                        ],
                        'assignments' => [
                            [
                                'title' => 'Module 1 Concept Reflection Brief',
                                'description' => "Summarize 3 core principles of {$cleanTitle} and a real-world use case.",
                                'instructions' => 'Submit a concise 300-word brief explaining how Module 1 principles apply to your target domain.',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Module 2: Practical Implementation',
                        'description' => 'Step-by-step workflows and guided exercises.',
                        'lessons' => [
                            ['title' => 'Guided Walkthrough & Setup', 'duration_minutes' => 18, 'is_preview' => false, 'content_text' => '<p>Hands-on implementation steps with checkpoints.</p>'],
                            ['title' => 'Common Pitfalls & Best Practices', 'duration_minutes' => 15, 'is_preview' => false, 'content_text' => '<p>How to avoid frequent mistakes and validate results.</p>'],
                        ],
                        'quizzes' => [
                            [
                                'title' => 'Module 2 Applied Check',
                                'description' => 'Assess workflow execution and troubleshooting steps.',
                                'passing_score' => 70,
                                'time_limit' => 15,
                                'questions' => [
                                    [
                                        'question' => 'What should be validated before finalizing an implementation step?',
                                        'type' => 'multiple-choice',
                                        'options' => ['Baseline assumptions and expected outputs', 'Random guesses without testing', 'Deleting audit logs', 'Skipping peer review'],
                                        'correct_answer' => 0,
                                    ],
                                ],
                            ],
                        ],
                        'assignments' => [],
                    ],
                    [
                        'title' => 'Module 3: Mastery & Capstone Review',
                        'description' => 'Apply everything in a realistic capstone scenario.',
                        'lessons' => [
                            ['title' => 'Capstone Brief & Evaluation Rubric', 'duration_minutes' => 12, 'is_preview' => false, 'content_text' => '<p>Capstone instructions and grading criteria.</p>'],
                        ],
                        'quizzes' => [],
                        'assignments' => [
                            [
                                'title' => "Final Capstone Project: {$cleanTitle}",
                                'description' => "Deliver an end-to-end solution applying all techniques from {$cleanTitle}.",
                                'instructions' => 'Upload your completed capstone report or project link along with verification notes.',
                            ],
                        ],
                    ],
                ],
            ];
        }, 6000);
    }

    /**
     * AI Studio: generate reviewable artifacts for curriculum, lessons, quizzes, assignments, FAQs, or marketing copy.
     */
    public function generateStudioContent(string $mode, string $prompt, array $context = []): array
    {
        $topic = trim($prompt) ?: ($context['course_title'] ?? 'Course Topic');
        $docText = $context['document_text'] ?? null;
        $docPart = $docText ? "\n\nUploaded Document Content:\n" . mb_substr($docText, 0, 6000) : '';

        $instructions = match ($mode) {
            'outline' => 'Return JSON { "topics": [ { "title": string, "description": string, "lessons": [ { "title": string, "duration_minutes": int, "is_preview": bool } ] } ] }.',
            'lesson_text' => 'Return JSON { "title": string, "content_text": string (rich HTML), "key_takeaways": [string] }.',
            'quiz_questions' => 'Return JSON { "questions": [ { "question_text": string, "type": "multiple_choice", "options": [string, string, string, string], "correct_index": int, "explanation": string, "difficulty": "easy|medium|hard" } ] } with 5 questions.',
            'assignment_rubric' => 'Return JSON { "title": string, "description": string, "accepted_submission_types": ["file","text","url"], "max_points": 100, "rubric": [ { "criterion": string, "points": int, "description": string } ] }.',
            'faqs' => 'Return JSON { "faqs": [ { "question": string, "answer": string } ] } with 5 items.',
            'marketing_copy' => 'Return JSON { "titles": [string, string, string], "seo_title": string, "seo_description": string, "seo_tags": string, "email": string, "social": string }.',
            'additional_bundle' => 'Return JSON { "tags": string, "seo_title": string, "seo_description": string, "seo_tags": string, "requirements": [string, string, string], "objectives": [string, string, string, string, string], "faqs": [ { "question": string, "answer": string } ] } tailored for LMS discovery and learners.',
            default => 'Return JSON { "text": string }.',
        };

        $fullPrompt = "AI Studio Mode: {$mode}. {$instructions}\nTopic/Prompt: {$topic}{$docPart}";

        return $this->generateJson($fullPrompt, function () use ($mode, $topic) {
            return match ($mode) {
                'outline' => [
                    'topics' => [
                        ['title' => "Section 1: Introduction to {$topic}", 'description' => 'Core foundations', 'lessons' => [
                            ['title' => "Overview of {$topic}", 'duration_minutes' => 10, 'is_preview' => true],
                            ['title' => 'Key Principles & Setup', 'duration_minutes' => 15, 'is_preview' => false],
                        ]],
                        ['title' => "Section 2: Applied {$topic}", 'description' => 'Hands-on execution', 'lessons' => [
                            ['title' => 'Practical Case Study', 'duration_minutes' => 20, 'is_preview' => false],
                            ['title' => 'Review & Next Steps', 'duration_minutes' => 12, 'is_preview' => false],
                        ]],
                    ],
                ],
                'lesson_text' => [
                    'title' => $topic,
                    'content_text' => "<h3>{$topic}</h3><p>In this lesson, we break down the essential concepts behind <strong>{$topic}</strong> and walk through practical steps you can apply immediately.</p><ul><li>Understand the primary objective and constraints.</li><li>Follow the repeatable workflow checklist.</li><li>Verify your output against quality benchmarks.</li></ul>",
                    'key_takeaways' => [
                        "Core mechanism of {$topic}",
                        'Step-by-step execution checklist',
                        'Verification and troubleshooting tips',
                    ],
                ],
                'quiz_questions' => [
                    'questions' => [
                        [
                            'question_text' => "Which statement best describes the primary goal of {$topic}?",
                            'type' => 'multiple_choice',
                            'options' => [
                                "Establishing a repeatable and verifiable workflow for {$topic}",
                                'Skipping validation to save initial setup time',
                                'Avoiding structured documentation',
                                'Relying solely on manual guesswork',
                            ],
                            'correct_index' => 0,
                            'explanation' => 'A structured, verifiable workflow ensures consistent and reliable outcomes.',
                            'difficulty' => 'easy',
                        ],
                        [
                            'question_text' => "When troubleshooting {$topic}, what should be verified first?",
                            'type' => 'multiple_choice',
                            'options' => [
                                'Input assumptions and baseline configuration',
                                'Deleting all prior logs',
                                'Changing every parameter simultaneously',
                                'Ignoring edge-case constraints',
                            ],
                            'correct_index' => 0,
                            'explanation' => 'Checking input assumptions and baseline settings isolates root causes quickly.',
                            'difficulty' => 'medium',
                        ],
                        [
                            'question_text' => "What is a recommended best practice before finalizing a {$topic} deliverable?",
                            'type' => 'multiple_choice',
                            'options' => [
                                'Run peer or rubric-based verification checks',
                                'Skip testing on realistic inputs',
                                'Hardcode environment-specific values',
                                'Remove version history',
                            ],
                            'correct_index' => 0,
                            'explanation' => 'Rubric-based verification catches gaps before release.',
                            'difficulty' => 'medium',
                        ],
                    ],
                ],
                'assignment_rubric' => [
                    'title' => "Practical Assignment: {$topic}",
                    'description' => "Apply what you learned in {$topic} by submitting a concise solution report and supporting artifact.",
                    'accepted_submission_types' => ['file', 'text', 'url'],
                    'max_points' => 100,
                    'rubric' => [
                        ['criterion' => 'Problem Understanding & Scope', 'points' => 25, 'description' => 'Clearly defines objectives, constraints, and assumptions.'],
                        ['criterion' => 'Technical Execution', 'points' => 45, 'description' => 'Applies concepts accurately with clean structure.'],
                        ['criterion' => 'Verification & Clarity', 'points' => 30, 'description' => 'Includes evidence of testing and clear explanation.'],
                    ],
                ],
                'faqs' => [
                    'faqs' => [
                        ['question' => "Who is this {$topic} course designed for?", 'answer' => 'Learners seeking practical, step-by-step mastery from foundational concepts to real-world execution.'],
                        ['question' => 'Do I get lifetime access and updates?', 'answer' => 'Yes, once enrolled you retain full access to all lessons, quizzes, and future updates.'],
                        ['question' => 'Are quizzes and assignments included?', 'answer' => 'Yes, every module includes knowledge checks and practical exercises to reinforce learning.'],
                    ],
                ],
                'marketing_copy' => [
                    'titles' => [
                        "{$topic}: Complete Practical Bootcamp",
                        "Mastering {$topic} From First Principles",
                        "Applied {$topic} for Real-World Results",
                    ],
                    'seo_title' => "{$topic} | Online Course & Certification",
                    'seo_description' => "Build real-world skills in {$topic} with structured video lessons, quizzes, and graded assignments.",
                    'seo_tags' => strtolower($topic) . ', online learning, practical course',
                    'email' => "Hi there,\n\nEnrollment is open for {$topic}. Inside you will find structured modules, downloadable templates, and feedback-driven assignments.\n\nSee you inside!",
                    'social' => "Level up your skills with {$topic} — hands-on lessons, interactive quizzes, and real-world projects. Enroll now!",
                ],
                'additional_bundle' => [
                    'tags' => strtolower(implode(', ', array_slice(preg_split('/\s+/', preg_replace('/[^a-zA-Z0-9\s]/', '', $topic)), 0, 5))) . ', applied learning, certification',
                    'seo_title' => "{$topic} | Structured Course, Labs & Certification",
                    'seo_description' => "Master {$topic} through structured modules, interactive flashcards, auto-graded quizzes, and practical rubric-graded projects.",
                    'seo_tags' => strtolower(implode(', ', array_slice(preg_split('/\s+/', preg_replace('/[^a-zA-Z0-9\s]/', '', $topic)), 0, 5))) . ', online course, labs, certificate',
                    'requirements' => [
                        'Foundational computer and internet literacy',
                        'Willingness to complete practical labs and knowledge checks',
                        'No prior specialist background required; Module 1 establishes core terminology',
                    ],
                    'objectives' => [
                        "Explain core concepts and architecture of {$topic}",
                        'Build structured workflows using real-world tools and templates',
                        'Evaluate solutions using clear rubrics and verification checks',
                        'Collaborate cleanly in class discussions and peer checkpoints',
                        'Deliver a complete portfolio-ready capstone project',
                    ],
                    'faqs' => [
                        ['question' => "Who should enroll in {$topic}?", 'answer' => 'Students, professionals, and practitioners looking for practical hands-on mastery.'],
                        ['question' => 'What assessments are included?', 'answer' => 'Interactive drills, auto-graded module quizzes, and rubric-graded assignments.'],
                        ['question' => 'Will I earn a verifiable certificate?', 'answer' => 'Yes. Completing all required modules and passing assessments unlocks an official verifiable certificate.'],
                    ],
                ],
                default => ['text' => "Generated content for {$topic}."],
            };
        });
    }
}
