<?php

/**
 * Full AI Course Creation Action Pipeline (Multimodal Extract -> Draft -> RustFS Cover -> Persist -> Async Engine Sync).
 */

namespace App\Actions;

use App\Jobs\ProvisionQuizToEngineJob;
use App\Jobs\SyncCourseToEngineJob;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseFaq;
use App\Models\CourseLanguage;
use App\Models\CourseTopic;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Services\GeminiService;
use App\Services\RustFsMediaService;
use App\Services\WolinetAiService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateFullCourseAction
{
    public function __construct(
        protected GeminiService $gemini,
        protected WolinetAiService $wolinetAi,
        protected RustFsMediaService $rustFs,
    ) {
    }

    /**
     * Extract reference context from uploaded document (.txt, .md, .csv, .html, .json, .pdf) and/or reference URL.
     *
     * @return array{document_text: ?string, reference_excerpt: ?string}
     */
    public function extractContext(?UploadedFile $document, ?string $referenceUrl = null): array
    {
        $docText = null;
        if ($document instanceof UploadedFile) {
            $ext = strtolower($document->getClientOriginalExtension() ?: '');
            $realPath = $document->getRealPath();
            if ($realPath && is_file($realPath)) {
                if ($ext === 'pdf') {
                    $raw = @file_get_contents($realPath) ?: '';
                    // Best-effort lightweight ASCII/UTF-8 text stream scan for PDFs when offline
                    if (preg_match_all('/\(([^()]{3,400})\)/', $raw, $m)) {
                        $docText = mb_substr(implode(' ', $m[1]), 0, 6000);
                    }
                    if ((! $docText || mb_strlen($docText) < 40) && $this->wolinetAi->isConfigured()) {
                        $b64 = 'data:application/pdf;base64,' . base64_encode($raw);
                        $ocr = $this->wolinetAi->runOcr($b64);
                        if (! empty($ocr['ok'])) {
                            $docText = (string) ($ocr['data']['text'] ?? $ocr['data']['markdown'] ?? $ocr['data']['content'] ?? '');
                        }
                    }
                } else {
                    $docText = @file_get_contents($realPath) ?: null;
                }
            }
        }

        $refExcerpt = null;
        $cleanUrl = trim((string) $referenceUrl);
        if ($cleanUrl !== '' && filter_var($cleanUrl, FILTER_VALIDATE_URL)) {
            if ($this->wolinetAi->isConfigured()) {
                try {
                    if (str_ends_with(strtolower(strtok($cleanUrl, '?') ?: $cleanUrl), '.pdf')) {
                        $ocr = $this->wolinetAi->runOcr($cleanUrl);
                        if (! empty($ocr['ok'])) {
                            $refExcerpt = (string) ($ocr['data']['text'] ?? $ocr['data']['markdown'] ?? '');
                        }
                    } else {
                        $fetched = $this->wolinetAi->browserFetch($cleanUrl);
                        if (! empty($fetched['ok'])) {
                            $refExcerpt = (string) ($fetched['data']['content'] ?? $fetched['data']['text'] ?? $fetched['data']['markdown'] ?? '');
                        }
                    }
                } catch (Throwable) {
                    // Graceful fallback when gateway is offline
                }
            }
        }

        return [
            'document_text' => $docText ? mb_substr(trim($docText), 0, 6000) : null,
            'reference_excerpt' => $refExcerpt ? mb_substr(trim($refExcerpt), 0, 4000) : null,
        ];
    }

    /**
     * Draft and persist a full course, upload generated cover thumbnail cleanly, and queue silent engine sync.
     *
     * @return array{course: Course, source: string, stats: array<string, int>}
     */
    public function execute(
        User $user,
        array $validated,
        ?UploadedFile $document = null
    ): array {
        $draft = null;
        $source = 'ai';

        if (! empty($validated['draft_json'])) {
            $decoded = json_decode((string) $validated['draft_json'], true);
            if (is_array($decoded) && ! empty($decoded['title'])) {
                $draft = $decoded;
            }
        }

        if ($draft === null) {
            $ctx = $this->extractContext($document, $validated['reference_url'] ?? null);
            $generated = $this->gemini->draftFullCourse(
                (string) ($validated['prompt'] ?? ''),
                $ctx['document_text'],
                [
                    'title' => $validated['title'] ?? null,
                    'reference_excerpt' => $ctx['reference_excerpt'],
                    'language' => $validated['language'] ?? null,
                    'category' => $validated['category'] ?? null,
                    'subcategory' => $validated['subcategory'] ?? null,
                    'difficulty' => $validated['difficulty'] ?? null,
                ]
            );
            if (! ($generated['ok'] ?? false) || empty($generated['data']) || ! is_array($generated['data'])) {
                throw new \RuntimeException(
                    (string) ($generated['error'] ?? 'Wolinet AI could not draft this course. Please verify your API key and try again.'),
                    (int) ($generated['status'] ?? 502)
                );
            }
            $draft = $generated['data'];
            $source = (string) ($generated['source'] ?? \App\Services\WolinetAiService::PROVIDER_WOLINET);
        }

        $isAdmin = $user->role === 'admin';
        $requestedStatus = $validated['status'] ?? 'draft';
        $courseStatus = $isAdmin
            ? (in_array($requestedStatus, ['draft', 'pending', 'published'], true) ? $requestedStatus : 'draft')
            : ($requestedStatus === 'published' ? 'pending' : 'draft');

        $pricingModel = $validated['pricing_model'] ?? 'free';
        $regularPrice = $pricingModel === 'paid' ? (float) ($validated['regular_price'] ?? 0) : null;

        $featuredImagePath = null;
        if (! empty($validated['generate_cover'])) {
            $featuredImagePath = $this->generateAndStoreCover((string) ($draft['title'] ?? 'University Course'));
        }

        $counts = ['topics' => 0, 'lessons' => 0, 'quizzes' => 0, 'assignments' => 0, 'faqs' => 0];
        $createdQuizIds = [];

        $course = DB::transaction(function () use ($draft, $user, $validated, $courseStatus, $pricingModel, $regularPrice, $featuredImagePath, &$counts, &$createdQuizIds) {
            $subcategoryModel = ! empty($validated['course_subcategory_id'])
                ? CourseCategory::find($validated['course_subcategory_id'])
                : null;

            $categoryModel = ! empty($validated['course_category_id'])
                ? CourseCategory::find($validated['course_category_id'])
                : ($subcategoryModel?->parent ?: CourseCategory::where('is_active', true)->whereNull('parent_id')->orderBy('display_order')->first());

            $languageModel = ! empty($validated['course_language_id'])
                ? CourseLanguage::find($validated['course_language_id'])
                : CourseLanguage::where('is_active', true)->orderBy('display_order')->first();

            $requirements = $draft['requirements'] ?? '';
            if (is_array($requirements)) {
                $requirements = implode("\n", array_filter(array_map('strval', $requirements)));
            }

            $objectives = $draft['outcomes'] ?? ($draft['objectives'] ?? '');
            if (is_array($objectives)) {
                $objectives = implode("\n", array_filter(array_map('strval', $objectives)));
            }

            $difficulty = in_array($draft['difficulty'] ?? '', ['beginner', 'intermediate', 'advanced'], true)
                ? $draft['difficulty']
                : 'intermediate';

            $created = Course::create([
                'instructor_id' => $user->id,
                'course_type' => 'course',
                'delivery_mode' => $validated['delivery_mode'] ?? 'online',
                'duration_label' => mb_substr((string) ($draft['duration_label'] ?? '4 Weeks • Self-Paced'), 0, 100),
                'title' => mb_substr((string) ($draft['title'] ?? 'AI Generated Course'), 0, 255),
                'description' => (string) ($draft['description'] ?? ''),
                'featured_image' => $featuredImagePath,
                'visibility' => 'public',
                'public_course' => true,
                'difficulty' => $difficulty,
                'pricing_model' => $pricingModel,
                'price_currency' => base_currency_code(),
                'regular_price' => $regularPrice,
                'course_category_id' => $categoryModel?->id,
                'course_subcategory_id' => $subcategoryModel?->id,
                'course_language_id' => $languageModel?->id,
                'category' => $categoryModel?->name,
                'language' => $languageModel?->name,
                'tags' => mb_substr((string) ($draft['tags'] ?? ($draft['seo_tags'] ?? '')), 0, 255),
                'requirements' => (string) $requirements,
                'objectives' => (string) $objectives,
                'seo_title' => mb_substr((string) ($draft['seo_title'] ?? ''), 0, 255),
                'seo_description' => (string) ($draft['seo_description'] ?? ''),
                'seo_tags' => mb_substr((string) ($draft['seo_tags'] ?? ''), 0, 255),
                'marketing_copy' => is_array($draft['marketing_copy'] ?? null) ? $draft['marketing_copy'] : null,
                'status' => $courseStatus,
                'engine_sync_status' => 'queued',
                'allow_online_f2f_payment' => true,
            ]);

            $faqs = is_array($draft['faqs'] ?? null) ? $draft['faqs'] : [];
            foreach ($faqs as $fIdx => $faq) {
                $q = trim((string) ($faq['question'] ?? ''));
                $a = trim((string) ($faq['answer'] ?? ''));
                if ($q !== '' && $a !== '') {
                    CourseFaq::create([
                        'course_id' => $created->id,
                        'question' => $q,
                        'answer' => $a,
                        'order' => $fIdx,
                    ]);
                    $counts['faqs']++;
                }
            }

            $previousTopicId = null;
            foreach ((array) ($draft['topics'] ?? []) as $tIdx => $topicData) {
                if (! is_array($topicData) || trim((string) ($topicData['title'] ?? '')) === '') {
                    continue;
                }

                $unlockRule = null;
                if ($tIdx > 0 && ! empty($topicData['unlock_after_previous']) && $previousTopicId) {
                    $unlockRule = [
                        'type' => 'previous_topic',
                        'source_topic_id' => $previousTopicId,
                        'min_score' => (int) ($topicData['unlock_min_score'] ?? 0),
                    ];
                }

                $topic = CourseTopic::create([
                    'course_id' => $created->id,
                    'title' => mb_substr((string) $topicData['title'], 0, 255),
                    'description' => $topicData['description'] ?? null,
                    'is_free' => $tIdx === 0 || ($created->pricing_model === 'free'),
                    'price' => 0,
                    'completion_rule' => 'all_items',
                    'unlock_rule' => $unlockRule,
                    'xp_points' => max(5, (int) ($topicData['xp_points'] ?? 20)),
                    'order' => $tIdx,
                ]);
                $previousTopicId = $topic->id;
                $counts['topics']++;

                foreach ((array) ($topicData['lessons'] ?? []) as $lIdx => $lessonData) {
                    if (! is_array($lessonData) || trim((string) ($lessonData['title'] ?? '')) === '') {
                        continue;
                    }
                    $durationMinutes = (int) ($lessonData['duration_minutes'] ?? 10);
                    $lessonType = in_array($lessonData['lesson_type'] ?? '', ['video', 'rich_page', 'interactive', 'checklist', 'forum', 'table', 'board'], true)
                        ? $lessonData['lesson_type']
                        : 'rich_page';

                    $videoType = $lessonType === 'interactive' ? 'interactive' : ($lessonType === 'video' ? 'url' : $lessonType);

                    Lesson::create([
                        'course_topic_id' => $topic->id,
                        'title' => mb_substr((string) $lessonData['title'], 0, 255),
                        'lesson_type' => $lessonType,
                        'description' => $lessonData['description'] ?? null,
                        'content_text' => $lessonData['content_text'] ?? ($lessonData['description'] ?? null),
                        'interactive_config' => is_array($lessonData['interactive_config'] ?? null) ? $lessonData['interactive_config'] : null,
                        'video_type' => $videoType,
                        'video_url' => null,
                        'completion_rule' => $lessonType === 'interactive' ? 'min_score' : 'view',
                        'xp_points' => 15,
                        'duration' => max(1, $durationMinutes),
                        'is_preview' => filter_var($lessonData['is_preview'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'is_live' => false,
                        'order' => $lIdx,
                    ]);
                    $counts['lessons']++;
                }

                foreach ((array) ($topicData['quizzes'] ?? []) as $qIdx => $quizData) {
                    if (! is_array($quizData) || trim((string) ($quizData['title'] ?? '')) === '') {
                        continue;
                    }

                    $quiz = Quiz::create([
                        'course_topic_id' => $topic->id,
                        'title' => mb_substr((string) $quizData['title'], 0, 255),
                        'description' => $quizData['description'] ?? null,
                        'passing_score' => (int) ($quizData['passing_score'] ?? 70),
                        'time_limit' => isset($quizData['time_limit']) ? (int) $quizData['time_limit'] : 15,
                        'shuffle_questions' => true,
                        'max_attempts' => 3,
                        'completion_rule' => 'pass_grade',
                        'xp_points' => 25,
                        'order' => $qIdx,
                    ]);
                    $counts['quizzes']++;
                    $createdQuizIds[] = $quiz->id;

                    foreach ((array) ($quizData['questions'] ?? []) as $qqIdx => $qItem) {
                        if (! is_array($qItem) || trim((string) ($qItem['question'] ?? '')) === '') {
                            continue;
                        }
                        QuizQuestion::create([
                            'quiz_id' => $quiz->id,
                            'question' => (string) $qItem['question'],
                            'type' => $qItem['type'] ?? 'multiple-choice',
                            'options' => is_array($qItem['options'] ?? null) ? array_values($qItem['options']) : [],
                            'correct_answer' => max(0, (int) ($qItem['correct_answer'] ?? 0)),
                            'correct_answer_text' => $qItem['correct_answer_text'] ?? null,
                            'explanation' => $qItem['explanation'] ?? null,
                            'marks' => max(1, (int) ($qItem['marks'] ?? 1)),
                            'order' => $qqIdx,
                        ]);
                    }
                }

                foreach ((array) ($topicData['assignments'] ?? []) as $aIdx => $assignData) {
                    if (! is_array($assignData) || trim((string) ($assignData['title'] ?? '')) === '') {
                        continue;
                    }
                    Assignment::create([
                        'course_topic_id' => $topic->id,
                        'title' => mb_substr((string) $assignData['title'], 0, 255),
                        'description' => $assignData['description'] ?? null,
                        'instructions' => $assignData['instructions'] ?? null,
                        'accepted_submission_types' => ['file', 'text', 'url'],
                        'rubric' => is_array($assignData['rubric'] ?? null) ? $assignData['rubric'] : null,
                        'max_score' => max(10, (int) ($assignData['max_score'] ?? 100)),
                        'completion_rule' => 'submit',
                        'xp_points' => 30,
                        'order' => $aIdx,
                    ]);
                    $counts['assignments']++;
                }
            }

            return $created;
        });

        try {
            SyncCourseToEngineJob::dispatch($course->id);
            foreach ($createdQuizIds as $quizId) {
                ProvisionQuizToEngineJob::dispatch($quizId);
            }
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Post-commit Sovereign Engine sync dispatch failed in GenerateFullCourseAction', [
                'course_id' => $course->id,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'course' => $course,
            'source' => $source,
            'stats' => $counts,
        ];
    }

    /**
     * Generate course cover thumbnail with Wolinet AI (with branded GD fallback) and store on public disk + RustFS.
     */
    public function generateAndStoreCover(string $courseTitle): ?string
    {
        $bytes = null;

        if ($this->wolinetAi->isConfigured()) {
            try {
                $result = $this->wolinetAi->generateImage(
                    "Clean, modern university course thumbnail illustration for {$courseTitle}. No text overlays, academic minimal editorial style.",
                    ['size' => '1024x1024', 'model' => 'Wolinet Image Pro']
                );

                $first = $result['data']['data'][0] ?? null;
                if (is_array($first)) {
                    if (! empty($first['b64_json'])) {
                        $bytes = base64_decode((string) $first['b64_json'], true) ?: null;
                    } elseif (! empty($first['url'])) {
                        $imgResp = Http::timeout(12)->get((string) $first['url']);
                        if ($imgResp->successful()) {
                            $bytes = $imgResp->body();
                        }
                    }
                }
            } catch (Throwable) {
                $bytes = null;
            }
        }

        if ($bytes === null || $bytes === '') {
            $bytes = $this->generateFallbackCoverBytes($courseTitle);
        }

        if ($bytes === null || $bytes === '') {
            return null;
        }

        try {
            $path = 'courses/ai-covers/course-' . uniqid() . '.png';
            Storage::disk('public')->put($path, $bytes);

            if ($this->rustFs->isConfiguredAndEnabled()) {
                try {
                    $this->rustFs->applyRuntimeDiskConfig();
                    Storage::disk('rustfs_media')->put($path, $bytes);
                } catch (Throwable) {
                    // Keep public copy when RustFS mirror fails transiently
                }
            }

            return $path;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Build a crisp 1280x720 branded PNG thumbnail using PHP GD when remote AI image generation is unavailable.
     */
    private function generateFallbackCoverBytes(string $courseTitle): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $w = 1280;
        $h = 720;
        $img = imagecreatetruecolor($w, $h);
        if (! $img) {
            return null;
        }

        // Gradient from deep OUT blue (#013BA6) to slate navy (#0F172A)
        for ($y = 0; $y < $h; $y++) {
            $ratio = $y / $h;
            $r = (int) round(1 + (15 - 1) * $ratio);
            $g = (int) round(59 + (23 - 59) * $ratio);
            $b = (int) round(166 + (42 - 166) * $ratio);
            $lineColor = imagecolorallocate($img, $r, $g, $b);
            imageline($img, 0, $y, $w, $y, $lineColor);
        }

        // Subtle geometric accents
        imagealphablending($img, true);
        $accentBlue = imagecolorallocatealpha($img, 34, 141, 221, 90);
        $accentGold = imagecolorallocatealpha($img, 244, 237, 45, 75);
        imagefilledellipse($img, (int) ($w * 0.85), (int) ($h * 0.2), 420, 420, $accentBlue);
        imagefilledellipse($img, (int) ($w * 0.14), (int) ($h * 0.85), 320, 320, $accentGold);

        $badgeBg = imagecolorallocate($img, 244, 237, 45);
        $navyText = imagecolorallocate($img, 15, 23, 42);
        $white = imagecolorallocate($img, 255, 255, 255);
        $muted = imagecolorallocate($img, 203, 213, 225);

        imagefilledrectangle($img, 88, 96, 300, 138, $badgeBg);
        imagestring($img, 5, 108, 109, 'SCLMS COURSE', $navyText);

        $title = trim(preg_replace('/\s+/', ' ', $courseTitle) ?: 'University Course');
        $lines = explode("\n", wordwrap(mb_substr($title, 0, 84), 28, "\n", true));
        $yPos = 220;
        foreach (array_slice($lines, 0, 3) as $line) {
            imagestring($img, 5, 88, $yPos, $line, $white);
            $yPos += 42;
        }
        imagestring($img, 4, 88, $h - 110, 'The Open University of Tanzania  |  Native Curriculum & Sovereign Media', $muted);

        ob_start();
        imagepng($img);
        $bytes = ob_get_clean();
        imagedestroy($img);

        return is_string($bytes) && $bytes !== '' ? $bytes : null;
    }
}
