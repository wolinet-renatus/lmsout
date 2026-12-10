<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\GenerateFullCourseAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourseRequest;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseCoInstructor;
use App\Models\CourseFaq;
use App\Models\CourseLanguage;
use App\Models\CourseTopic;
use App\Models\Lesson;
use App\Models\QuestionBank;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Assignment;
use App\Models\AssignmentFile;
use App\Jobs\ProvisionQuizToEngineJob;
use App\Jobs\SyncCourseToEngineJob;
use App\Jobs\TranscodeLessonVideoToHlsJob;
use App\Models\LessonAttachment;
use App\Services\FileUploadService;
use App\Services\GeminiService;
use App\Services\NotificationPreferenceService;
use App\Services\RustFsMediaService;
use App\Services\WolinetAiService;
use App\Services\YouTubePlaylistService;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\CourseUpdatedMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Course Builder Controller
 *
 * This controller handles the course builder functionality.
 *
 * @package App\Http\Controllers\Instructor
 * @author Renatus Bernardo
 */
class CourseBuilderController extends Controller
{
    /**
     * The file upload service
     *
     * @var \App\Services\FileUploadService
     */
    protected $fileUploadService;

    /**
     * The constructor
     *
     * @param \App\Services\FileUploadService $fileUploadService
     * @param \App\Services\NotificationPreferenceService $notificationPreferenceService
     */

    public function __construct(FileUploadService $fileUploadService, private NotificationPreferenceService $notificationPreferenceService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Display course builder page
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Contracts\View\View
     */
    public function create()
    {
        $user = Auth::user();

        if ($user->role !== 'admin' && !$user->is_approved) {
            return redirect()->route('instructor.pending');
        }

        return view('instructor.course-builder', array_merge([
            'course' => null,
            'courseDataArray' => null,
        ], $this->builderFormData()));
    }

    /**
     * Store course
     *
     * @param \App\Http\Requests\StoreCourseRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StoreCourseRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        if ($user->role !== 'admin' && !$user->is_approved) {
            return redirect()->route('instructor.pending')->with('error', 'Your instructor account is not approved yet.');
        }

        $taxonomy = $this->resolveTaxonomySelections($request);
        $categoryModel = $taxonomy['category'];
        $subcategoryModel = $taxonomy['subcategory'];
        $categoryLabel = $taxonomy['categoryLabel'];
        $languageModel = $taxonomy['language'];
        $languageLabel = $taxonomy['languageLabel'];

        DB::beginTransaction();

        try {

            $featuredImagePath = null;
            if ($request->hasFile('featured_image')) {
                $featuredImagePath = $this->fileUploadService->uploadCourseImage($request->file('featured_image'));
            }

            $introVideoPath = null;
            $introVideoDisk = 'public';
            if ($request->hasFile('intro_video')) {
                $uploadedIntro = $this->fileUploadService->uploadSovereignIntroVideo($request->file('intro_video'));
                $introVideoPath = $uploadedIntro['path'];
                $introVideoDisk = $uploadedIntro['disk'];
            } elseif ($request->filled('intro_video_path')) {
                $rawIntro = trim((string) $request->input('intro_video_path'));
                $rawIntro = preg_replace('#^https?://[^/]+/#i', '', $rawIntro) ?? $rawIntro;
                $introVideoPath = ltrim((string) preg_replace('#^storage/#i', '', ltrim($rawIntro, '/')), '/');
                $introVideoDisk = (string) ($request->input('intro_video_disk') ?: (app(RustFsMediaService::class)->isConfiguredAndEnabled() ? 'rustfs_media' : 'public'));
            }

            $isAdmin = $user->role === 'admin';
            $assignedInstructorId = $isAdmin && $request->filled('instructor_id')
                ? (int) $request->input('instructor_id')
                : $user->id;
            $courseStatus = $isAdmin && in_array($request->input('status'), ['draft', 'pending', 'published', 'archived'], true)
                ? $request->input('status')
                : ($request->input('status') === 'published' ? 'pending' : 'draft');

            $course = Course::create([
                'instructor_id' => $assignedInstructorId,
                'assistant_instructor_id' => $request->filled('assistant_instructor_id') ? (int) $request->input('assistant_instructor_id') : null,
                'course_type' => in_array($request->input('course_type'), ['course', 'quiz', 'test_series'], true) ? $request->input('course_type') : 'course',
                'delivery_mode' => in_array($request->input('delivery_mode'), ['online', 'face_to_face', 'hybrid'], true) ? $request->input('delivery_mode') : 'online',
                'default_branch_id' => $request->filled('default_branch_id') ? (int) $request->input('default_branch_id') : null,
                'default_venue_id' => $request->filled('default_venue_id') ? (int) $request->input('default_venue_id') : null,
                'duration_label' => $request->input('duration_label'),
                'drip_enabled' => filter_var($request->input('drip_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'title' => $request->title,
                'description' => $request->description,
                'featured_image' => $featuredImagePath,
                'intro_video' => $introVideoPath,
                'intro_video_disk' => $introVideoPath ? $introVideoDisk : null,
                'visibility' => $request->visibility,
                'public_course' => filter_var($request->input('public_course', false), FILTER_VALIDATE_BOOLEAN),
                'max_students' => filter_var($request->input('public_course', false), FILTER_VALIDATE_BOOLEAN) ? null : $request->max_students,
                'difficulty' => $request->difficulty,
                'pricing_model' => $request->pricing_model,
                'price_currency' => normalize_currency_code($request->input('price_currency', base_currency_code()), base_currency_code()),
                'regular_price' => $request->pricing_model === 'paid' ? $request->regular_price : null,
                'sale_price' => $request->pricing_model === 'paid' ? $request->sale_price : null,
                'schedule_enabled' => filter_var($request->input('schedule_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'schedule_date' => filter_var($request->input('schedule_enabled', false), FILTER_VALIDATE_BOOLEAN) ? $request->schedule_date : null,
                'course_category_id' => $categoryModel?->id,
                'course_subcategory_id' => $subcategoryModel?->id,
                'course_language_id' => $languageModel?->id,
                'category' => $categoryLabel,
                'language' => $languageLabel,
                'tags' => $request->tags,
                'requirements' => $request->requirements,
                'objectives'   => $request->objectives,
                'seo_title' => $request->input('seo_title'),
                'seo_description' => $request->input('seo_description'),
                'seo_tags' => $request->input('seo_tags'),
                'marketing_copy' => is_array($request->input('marketing_copy')) ? $request->input('marketing_copy') : null,
                'status'       => $courseStatus,
                'is_live_course' => filter_var($request->input('is_live_course', false), FILTER_VALIDATE_BOOLEAN),
                'has_discount' => filter_var($request->input('has_discount', false), FILTER_VALIDATE_BOOLEAN),
                'discount_amount' => (float) ($request->input('discount_amount', 0) ?: 0),
                'attendance_threshold' => max(0, min(100, (int) ($request->input('attendance_threshold', 75) ?? 75))),
                'allow_online_f2f_payment' => filter_var($request->input('allow_online_f2f_payment', true), FILTER_VALIDATE_BOOLEAN),
                'f2f_commission_enabled' => $isAdmin ? filter_var($request->input('f2f_commission_enabled', false), FILTER_VALIDATE_BOOLEAN) : false,
            ]);

            $this->syncCoInstructors($course, $request->input('co_instructors', []));
            $this->syncFaqs($course, $request->input('faqs', []));

            if ($request->has('topics') && is_array($request->topics)) {
                foreach ($request->topics as $topicIndex => $topicData) {
                    $topicIsFree = array_key_exists('is_free', $topicData)
                        ? filter_var($topicData['is_free'], FILTER_VALIDATE_BOOLEAN)
                        : true;
                    $topicPrice = $topicIsFree ? 0 : max(0, (float) ($topicData['price'] ?? 0));
                    if ($topicPrice <= 0) {
                        $topicIsFree = true;
                    }

                    $topic = CourseTopic::create([
                        'course_id' => $course->id,
                        'title' => $topicData['title'] ?? '',
                        'description' => $topicData['description'] ?? null,
                        'is_free' => $topicIsFree,
                        'price' => $topicPrice,
                        'drip_days' => isset($topicData['drip_days']) && $topicData['drip_days'] !== '' ? max(0, (int) $topicData['drip_days']) : null,
                        'drip_date' => ! empty($topicData['drip_date']) ? $topicData['drip_date'] : null,
                        'completion_rule' => $topicData['completion_rule'] ?? 'all_items',
                        'unlock_rule' => $this->decodeJsonField($topicData['unlock_rule'] ?? null),
                        'xp_points' => max(0, (int) ($topicData['xp_points'] ?? 20)),
                        'order' => $topicIndex,
                    ]);

                    if (isset($topicData['lessons']) && is_array($topicData['lessons'])) {
                        foreach ($topicData['lessons'] as $lessonIndex => $lessonData) {
                            $lessonVideoPath = null;
                            $lessonVideoUrl = null;
                            $storageDisk = 'public';
                            $hlsStatus = null;
                            $videoType = $lessonData['video_type'] ?? 'url';
                            $isLiveLesson = $videoType === 'live';
                            $isSovereignVideo = in_array($videoType, ['upload', 'rustfs'], true);
                            $isMoodleLesson = $videoType === 'moodle';

                            if (!$isLiveLesson && $isSovereignVideo) {
                                $videoFile = null;
                                $simpleKey = "lesson_video_{$topicIndex}_{$lessonIndex}";

                                if ($request->hasFile($simpleKey)) {
                                    $videoFile = $request->file($simpleKey);
                                } elseif ($request->hasFile("topics.{$topicIndex}.lessons.{$lessonIndex}.video_file")) {
                                    $videoFile = $request->file("topics.{$topicIndex}.lessons.{$lessonIndex}.video_file");
                                } else {
                                    $allFiles = $request->allFiles();
                                    if (isset($allFiles[$simpleKey])) {
                                        $videoFile = $allFiles[$simpleKey];
                                    } elseif (isset($allFiles['topics'][$topicIndex]['lessons'][$lessonIndex]['video_file'])) {
                                        $videoFile = $allFiles['topics'][$topicIndex]['lessons'][$lessonIndex]['video_file'];
                                    }
                                }

                                if ($videoFile && $videoFile instanceof \Illuminate\Http\UploadedFile) {
                                    $uploaded = $this->fileUploadService->uploadSovereignLessonVideo($videoFile);
                                    $lessonVideoPath = $uploaded['path'];
                                    $storageDisk = $uploaded['disk'];
                                    $hlsStatus = 'pending';
                                } elseif (!empty($lessonData['video_path'])) {
                                    $rawPath = trim((string) $lessonData['video_path']);
                                    $rawPath = preg_replace('#^https?://[^/]+/#i', '', $rawPath) ?? $rawPath;
                                    $lessonVideoPath = ltrim((string) preg_replace('#^storage/#i', '', ltrim($rawPath, '/')), '/');
                                    $storageDisk = $lessonData['storage_disk'] ?? (app(RustFsMediaService::class)->isConfiguredAndEnabled() ? 'rustfs_media' : 'public');
                                    $hlsStatus = 'pending';
                                }
                            } elseif (!$isLiveLesson) {
                                $lessonVideoUrl = $lessonData['video_url'] ?? ($lessonData['moodle_launch_url'] ?? null);
                            }

                            $createdLesson = Lesson::create([
                                'course_topic_id'   => $topic->id,
                                'title'             => $lessonData['title'] ?? '',
                                'lesson_type'       => $lessonData['lesson_type'] ?? ($isLiveLesson ? 'live' : ($isMoodleLesson || $videoType === 'interactive' ? 'interactive' : (in_array($videoType, ['rich_page', 'forum', 'table', 'board', 'checklist'], true) ? $videoType : 'video'))),
                                'description'       => $lessonData['description'] ?? null,
                                'content_text'      => $lessonData['content_text'] ?? null,
                                'interactive_config' => $this->decodeJsonField($lessonData['interactive_config'] ?? null),
                                'video_type'        => $videoType,
                                'video_url'         => $isLiveLesson ? null : $lessonVideoUrl,
                                'video_path'        => ($isLiveLesson || $isMoodleLesson) ? null : $lessonVideoPath,
                                'storage_disk'      => $storageDisk,
                                'hls_status'        => $hlsStatus,
                                'moodle_course_id'  => $isMoodleLesson ? ($lessonData['moodle_course_id'] ?? null) : null,
                                'moodle_cmid'       => $isMoodleLesson ? ($lessonData['moodle_cmid'] ?? null) : null,
                                'moodle_launch_url' => $isMoodleLesson ? ($lessonData['moodle_launch_url'] ?? $lessonVideoUrl) : null,
                                'duration'          => $lessonData['duration'] ?? null,
                                'completion_rule'   => $lessonData['completion_rule'] ?? 'manual',
                                'min_quiz_pass_score' => isset($lessonData['min_quiz_pass_score']) && $lessonData['min_quiz_pass_score'] !== '' ? (int) $lessonData['min_quiz_pass_score'] : null,
                                'xp_points'         => max(0, (int) ($lessonData['xp_points'] ?? 10)),
                                'is_preview'        => filter_var($lessonData['is_preview'] ?? false, FILTER_VALIDATE_BOOLEAN),
                                'is_free'           => filter_var($lessonData['is_free'] ?? false, FILTER_VALIDATE_BOOLEAN),
                                'drip_days'         => isset($lessonData['drip_days']) && $lessonData['drip_days'] !== '' ? max(0, (int) $lessonData['drip_days']) : null,
                                'drip_date'         => ! empty($lessonData['drip_date']) ? $lessonData['drip_date'] : null,
                                'is_live'           => $isLiveLesson,
                                'order'             => $lessonIndex,
                            ]);

                            if ($hlsStatus === 'pending' && $lessonVideoPath) {
                                try {
                                    TranscodeLessonVideoToHlsJob::dispatch($createdLesson->id);
                                } catch (\Throwable $e) {
                                    Log::warning('HLS transcode dispatch failed on course store', ['lesson_id' => $createdLesson->id, 'error' => $e->getMessage()]);
                                }
                            }

                            $this->syncLessonAttachments($request, $createdLesson, $topicIndex, $lessonIndex, $lessonData);
                        }
                    }

                    if (isset($topicData['quizzes']) && is_array($topicData['quizzes'])) {
                        foreach ($topicData['quizzes'] as $quizIndex => $quizData) {
                            $quiz = Quiz::create([
                                'course_topic_id' => $topic->id,
                                'question_bank_id' => ! empty($quizData['question_bank_id']) ? (int) $quizData['question_bank_id'] : null,
                                'random_questions_count' => ! empty($quizData['random_questions_count']) ? (int) $quizData['random_questions_count'] : null,
                                'shuffle_questions' => filter_var($quizData['shuffle_questions'] ?? true, FILTER_VALIDATE_BOOLEAN),
                                'max_attempts' => max(1, (int) ($quizData['max_attempts'] ?? 3)),
                                'title' => $quizData['title'] ?? '',
                                'description' => $quizData['description'] ?? null,
                                'passing_score' => $quizData['passing_score'] ?? 60,
                                'time_limit' => $quizData['time_limit'] ?? null,
                                'completion_rule' => $quizData['completion_rule'] ?? 'pass_grade',
                                'xp_points' => max(0, (int) ($quizData['xp_points'] ?? 25)),
                                'order' => $quizIndex,
                            ]);

                            if (isset($quizData['questions']) && is_array($quizData['questions'])) {
                                foreach ($quizData['questions'] as $questionIndex => $questionData) {
                                    $questionType = (string) ($questionData['type'] ?? 'multiple-choice');
                                    $options = $this->normalizeQuestionOptions($questionData['options'] ?? [], $questionType);

                                    QuizQuestion::create([
                                        'quiz_id' => $quiz->id,
                                        'question' => $questionData['question'] ?? '',
                                        'type' => $questionType,
                                        'options' => $options,
                                        'correct_answer' => max(0, (int) ($questionData['correct_answer'] ?? 0)),
                                        'correct_answer_text' => $questionData['correct_answer_text'] ?? null,
                                        'explanation' => $questionData['explanation'] ?? null,
                                        'marks' => max(1, (int) ($questionData['marks'] ?? 1)),
                                        'order' => $questionIndex,
                                    ]);
                                }
                            }
                        }
                    }

                    if (isset($topicData['assignments']) && is_array($topicData['assignments'])) {
                        foreach ($topicData['assignments'] as $assignmentIndex => $assignmentData) {
                            $assignment = Assignment::create([
                                'course_topic_id' => $topic->id,
                                'title' => $assignmentData['title'] ?? '',
                                'description' => $assignmentData['description'] ?? null,
                                'instructions' => $assignmentData['instructions'] ?? null,
                                'rubric' => $this->decodeJsonField($assignmentData['rubric'] ?? null),
                                'max_score' => max(1, (int) ($assignmentData['max_score'] ?? 100)),
                                'completion_rule' => $assignmentData['completion_rule'] ?? 'submit',
                                'xp_points' => max(0, (int) ($assignmentData['xp_points'] ?? 30)),
                                'order' => $assignmentIndex,
                            ]);

                            if (isset($assignmentData['existing_files']) && is_array($assignmentData['existing_files'])) {
                                foreach ($assignmentData['existing_files'] as $existingFile) {
                                    if (!empty($existingFile['url'])) {
                                        $url = $existingFile['url'];
                                        $filePath = str_replace(asset('storage/'), '', $url);
                                        $filePath = str_replace(asset(''), '', $filePath);
                                        $filePath = ltrim($filePath, '/');

                                        [$fileSize, $mimeType] = $this->publicDiskFileMeta($filePath);

                                        AssignmentFile::create([
                                            'assignment_id' => $assignment->id,
                                            'file_path' => $filePath,
                                            'original_filename' => $existingFile['name'] ?? basename($filePath),
                                            'file_size' => $fileSize,
                                            'mime_type' => $mimeType,
                                        ]);
                                    }
                                }
                            }

                            $assignmentFiles = [];
                            $allFiles = $request->allFiles();
                            $fileIndex = 0;

                            while (true) {
                                $simpleKey = "assignment_file_{$topicIndex}_{$assignmentIndex}_{$fileIndex}";
                                if (isset($allFiles[$simpleKey]) && $allFiles[$simpleKey] instanceof \Illuminate\Http\UploadedFile) {
                                    $assignmentFiles[] = $allFiles[$simpleKey];
                                    $fileIndex++;
                                } else {
                                    break;
                                }
                            }

                            if (empty($assignmentFiles)) {
                                $nestedKey = "topics.{$topicIndex}.assignments.{$assignmentIndex}.files";
                                if ($request->hasFile($nestedKey)) {
                                    $files = $request->file($nestedKey);
                                    if (!is_array($files)) {
                                        $files = [$files];
                                    }
                                    $assignmentFiles = array_merge($assignmentFiles, $files);
                                } elseif (isset($allFiles['topics'][$topicIndex]['assignments'][$assignmentIndex]['files'])) {
                                    $files = $allFiles['topics'][$topicIndex]['assignments'][$assignmentIndex]['files'];
                                    if (!is_array($files)) {
                                        $files = [$files];
                                    }
                                    $assignmentFiles = array_merge($assignmentFiles, $files);
                                }
                            }

                            foreach ($assignmentFiles as $file) {
                                if ($file instanceof \Illuminate\Http\UploadedFile) {
                                    $fileData = $this->fileUploadService->uploadAssignmentFile($file);

                                    AssignmentFile::create([
                                        'assignment_id' => $assignment->id,
                                        'file_path' => $fileData['file_path'],
                                        'original_filename' => $fileData['original_filename'],
                                        'file_size' => $fileData['file_size'],
                                        'mime_type' => $fileData['mime_type'],
                                    ]);
                                }
                            }
                        }
                    }
                }
            }

            DB::commit();

            try {
                SyncCourseToEngineJob::dispatch($course->id);
                foreach ($course->topics()->with('quizzes')->get() as $syncedTopic) {
                    foreach ($syncedTopic->quizzes as $syncedQuiz) {
                        ProvisionQuizToEngineJob::dispatch($syncedQuiz->id);
                    }
                }
            } catch (\Throwable $syncEx) {
                Log::warning('Post-commit Sovereign Engine sync dispatch failed on store', [
                    'course_id' => $course->id,
                    'error' => $syncEx->getMessage(),
                ]);
            }

            if ($course->status === 'published') {
                $successMessage = 'Course published successfully!';
            } elseif ($course->status === 'pending') {
                $successMessage = 'Course submitted successfully! It is pending admin approval.';
            } else {
                $successMessage = 'Course saved as draft successfully!';
            }

            $redirectUrl = $isAdmin ? route('admin.courses.index') : route('instructor.courses');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMessage,
                    'redirect_url' => $redirectUrl,
                    'course' => [
                        'id' => $course->id,
                        'title' => $course->title,
                        'status' => $course->status,
                        'url' => $redirectUrl,
                    ],
                ], 200);
            }

            return redirect()->to($redirectUrl)
                ->with('success', $successMessage);

        } catch (ValidationException $e) {
            DB::rollBack();

            if (isset($featuredImagePath)) {
                $this->fileUploadService->deleteFile($featuredImagePath);
            }
            if (isset($introVideoPath)) {
                $this->fileUploadService->deleteFile($introVideoPath);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors(),
                ], 422);
            }

            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            if (isset($featuredImagePath)) {
                $this->fileUploadService->deleteFile($featuredImagePath);
            }
            if (isset($introVideoPath)) {
                $this->fileUploadService->deleteFile($introVideoPath);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create course: ' . $e->getMessage(),
                    'error' => config('app.debug') ? $e->getMessage() : 'An error occurred. Please try again.',
                ], 422);
            }

            return back()
                ->withInput()
                ->with('error', 'Failed to create course. Please try again.');
        }
    }

    /**
     * Display course edit page
     */
    public function edit($id)
    {
        $user = Auth::user();

        if ($user->role !== 'admin' && !$user->is_approved) {
            return redirect()->route('instructor.pending');
        }

        $course = Course::with([
            'topics.lessons.attachments',
            'topics.quizzes.questions',
            'topics.assignments.files',
            'coInstructors.user:id,name,email',
            'faqs',
        ])->findOrFail($id);

        if (!$course->canUserManageCurriculum($user)) {
            abort(403, 'Unauthorized action.');
        }

        $courseDataArray = [
            'id' => $course->id,
            'instructor_id' => $course->instructor_id,
            'assistant_instructor_id' => $course->assistant_instructor_id,
            'course_type' => $course->course_type ?? 'course',
            'delivery_mode' => $course->delivery_mode ?? 'online',
            'default_branch_id' => $course->default_branch_id,
            'default_venue_id' => $course->default_venue_id,
            'duration_label' => $course->duration_label,
            'attendance_threshold' => $course->attendance_threshold ?? 75,
            'has_discount' => (bool) $course->has_discount,
            'discount_amount' => $course->discount_amount ?? 0,
            'allow_online_f2f_payment' => (bool) ($course->allow_online_f2f_payment ?? true),
            'f2f_commission_enabled' => (bool) $course->f2f_commission_enabled,
            'drip_enabled' => (bool) $course->drip_enabled,
            'status' => $course->status,
            'title' => $course->title,
            'description' => $course->description,
            'visibility' => $course->visibility,
            'public_course' => $course->public_course,
            'max_students' => $course->max_students,
            'difficulty' => $course->difficulty,
            'pricing_model' => $course->pricing_model,
            'price_currency' => $course->getPriceCurrencyCode(),
            'regular_price' => $course->regular_price,
            'sale_price' => $course->sale_price,
            'schedule_enabled' => $course->schedule_enabled,
            'schedule_date' => $course->schedule_date ? $course->schedule_date->format('Y-m-d\TH:i') : null,
            'course_category_id' => $course->course_category_id,
            'course_subcategory_id' => $course->course_subcategory_id,
            'course_language_id' => $course->course_language_id,
            'category' => $course->category,
            'language' => $course->language,
            'category_label' => $course->category,
            'language_label' => $course->language,
            'tags' => $course->tags,
            'requirements' => $course->requirements,
            'objectives' => $course->objectives,
            'seo_title' => $course->seo_title,
            'seo_description' => $course->seo_description,
            'seo_tags' => $course->seo_tags,
            'marketing_copy' => $course->marketing_copy,
            'co_instructors' => $course->coInstructors->map(fn ($co) => [
                'email' => $co->user?->email ?? '',
                'name' => $co->user?->name ?? '',
                'revenue_share' => (float) $co->revenue_share,
                'can_edit' => (bool) $co->can_edit,
            ])->values()->all(),
            'faqs' => $course->faqs->map(fn ($faq) => [
                'question' => $faq->question,
                'answer' => $faq->answer,
            ])->values()->all(),
            'featured_image' => $course->featured_image ? $course->thumbnail : null,
            'featured_image_path' => $course->featured_image,
            'intro_video' => $course->intro_video_url,
            'intro_video_path' => $course->intro_video,
            'intro_video_disk' => $course->intro_video_disk,
            'engine_sync_status' => $course->engine_sync_status,
            'engine_synced_at' => optional($course->engine_synced_at)?->diffForHumans(),
            'moodle_course_id' => $course->moodle_course_id,
            'topics' => $course->topics->map(function ($topic) {
                return [
                    'id' => $topic->id,
                    'title' => $topic->title,
                    'description' => $topic->description,
                    'isFree' => (bool) ($topic->is_free ?? true),
                    'price' => (float) ($topic->price ?? 0),
                    'dripDays' => $topic->drip_days,
                    'dripDate' => $topic->drip_date ? $topic->drip_date->format('Y-m-d\TH:i') : '',
                    'completionRule' => $topic->completion_rule ?? 'all_items',
                    'unlockRule' => $topic->unlock_rule,
                    'xpPoints' => (int) ($topic->xp_points ?? 20),
                    'lessons' => $topic->lessons->map(function ($lesson) {
                        return [
                            'id'               => $lesson->id,
                            'title'            => $lesson->title,
                            'lessonType'       => $lesson->lesson_type ?: 'video',
                            'description'      => $lesson->description,
                            'contentText'      => $lesson->content_text,
                            'interactiveConfig' => $lesson->interactive_config,
                            'type'             => 'lesson',
                            'videoType'        => $lesson->video_type,
                            'videoUrl'         => $lesson->getRawOriginal('video_url') ?: $lesson->video_url,
                            'videoPath'        => $lesson->video_path ? ltrim((string) $lesson->video_path, '/') : null,
                            'storageDisk'      => $lesson->storage_disk ?? 'public',
                            'hlsStatus'        => $lesson->hls_status,
                            'moodleCourseId'   => $lesson->moodle_course_id,
                            'moodleCmid'       => $lesson->moodle_cmid,
                            'moodleLaunchUrl'  => $lesson->moodle_launch_url,
                            'duration'         => $lesson->duration,
                            'completionRule'   => $lesson->completion_rule ?? 'manual',
                            'minQuizPassScore' => $lesson->min_quiz_pass_score,
                            'xpPoints'         => (int) ($lesson->xp_points ?? 10),
                            'isPreview'        => $lesson->is_preview,
                            'isFree'           => (bool) ($lesson->is_free ?? false),
                            'dripDays'         => $lesson->drip_days,
                            'dripDate'         => $lesson->drip_date ? $lesson->drip_date->format('Y-m-d\TH:i') : '',
                            'isLive'           => (bool) $lesson->is_live,
                            'liveClassId'      => $lesson->live_class_id,
                            'attachments'      => $lesson->attachments->map(fn ($att) => [
                                'id' => $att->id,
                                'name' => $att->original_filename,
                                'title' => $att->title,
                                'size' => $att->file_size,
                            ])->values()->all(),
                        ];
                    })->toArray(),
                    'quizzes' => $topic->quizzes->map(function ($quiz) {
                        return [
                            'id' => $quiz->id,
                            'questionBankId' => $quiz->question_bank_id,
                            'randomQuestionsCount' => $quiz->random_questions_count,
                            'shuffleQuestions' => (bool) ($quiz->shuffle_questions ?? true),
                            'maxAttempts' => (int) ($quiz->max_attempts ?? 3),
                            'title' => $quiz->title,
                            'description' => $quiz->description,
                            'type' => 'quiz',
                            'passingScore' => $quiz->passing_score,
                            'timeLimit' => $quiz->time_limit,
                            'completionRule' => $quiz->completion_rule ?? 'pass_grade',
                            'xpPoints' => (int) ($quiz->xp_points ?? 25),
                            'questions' => $quiz->questions->map(function ($question) {
                                return [
                                    'id' => $question->id,
                                    'question' => $question->question,
                                    'type' => $question->type,
                                    'options' => $question->options,
                                    'correctAnswer' => max(0, (int) ($question->correct_answer ?? 0)),
                                    'correctAnswerText' => $question->correct_answer_text,
                                    'explanation' => $question->explanation,
                                    'marks' => (int) ($question->marks ?? 1),
                                ];
                            })->toArray(),
                        ];
                    })->toArray(),
                    'assignments' => $topic->assignments->map(function ($assignment) {
                        return [
                            'id' => $assignment->id,
                            'title' => $assignment->title,
                            'description' => $assignment->description,
                            'instructions' => $assignment->instructions,
                            'rubric' => $assignment->rubric,
                            'maxScore' => (int) ($assignment->max_score ?? 100),
                            'completionRule' => $assignment->completion_rule ?? 'submit',
                            'xpPoints' => (int) ($assignment->xp_points ?? 30),
                            'type' => 'assignment',
                            'attachments' => $assignment->files->map(function ($file) {
                                return [
                                    'id' => $file->id,
                                    'url' => $file->url,
                                    'name' => $file->original_filename,
                                ];
                            })->toArray(),
                        ];
                    })->toArray(),
                ];
            })->toArray(),
        ];

        return view('instructor.course-builder', array_merge([
            'course' => $course,
            'courseDataArray' => $courseDataArray,
        ], $this->builderFormData($course)));
    }

    /**
     * Update course
     */
    public function update(StoreCourseRequest $request, $id)
    {
        $user = Auth::user();

        if ($user->role !== 'admin' && !$user->is_approved) {
            return redirect()->route('instructor.pending')->with('error', 'Your instructor account is not approved yet.');
        }

        $course = Course::findOrFail($id);

        if (!$course->canUserManageCurriculum($user)) {
            abort(403, 'Unauthorized action.');
        }

        $isAdmin = $user->role === 'admin';
        $canManagePricingAndTeam = $course->canUserManagePricingAndTeam($user);

        $taxonomy = $this->resolveTaxonomySelections($request);
        $categoryModel = $taxonomy['category'];
        $subcategoryModel = $taxonomy['subcategory'];
        $categoryLabel = $taxonomy['categoryLabel'];
        $languageModel = $taxonomy['language'];
        $languageLabel = $taxonomy['languageLabel'];

        $originalStatus = $course->status;

        DB::beginTransaction();

        try {
            $featuredImagePath = $course->featured_image;
            if ($request->hasFile('featured_image')) {
                if ($course->featured_image) {
                    $this->fileUploadService->deleteFile($course->featured_image);
                }
                $featuredImagePath = $this->fileUploadService->uploadCourseImage($request->file('featured_image'));
            } elseif ($request->boolean('remove_featured_image')) {
                if ($course->featured_image) {
                    $this->fileUploadService->deleteFile($course->featured_image);
                }
                $featuredImagePath = null;
            }

            $introVideoPath = $course->intro_video;
            $introVideoDisk = $course->intro_video_disk ?: 'public';
            if ($request->hasFile('intro_video')) {
                if ($course->intro_video && ! str_starts_with($course->intro_video, 'http')) {
                    app(RustFsMediaService::class)->deleteLessonMedia($course->intro_video_disk ?: 'public', $course->intro_video);
                }
                $uploadedIntro = $this->fileUploadService->uploadSovereignIntroVideo($request->file('intro_video'));
                $introVideoPath = $uploadedIntro['path'];
                $introVideoDisk = $uploadedIntro['disk'];
            } elseif ($request->boolean('remove_intro_video')) {
                if ($course->intro_video && ! str_starts_with($course->intro_video, 'http')) {
                    app(RustFsMediaService::class)->deleteLessonMedia($course->intro_video_disk ?: 'public', $course->intro_video);
                }
                $introVideoPath = null;
                $introVideoDisk = null;
            } elseif ($request->filled('intro_video_path')) {
                $rawIntro = trim((string) $request->input('intro_video_path'));
                $rawIntro = preg_replace('#^https?://[^/]+/#i', '', $rawIntro) ?? $rawIntro;
                $introVideoPath = ltrim((string) preg_replace('#^storage/#i', '', ltrim($rawIntro, '/')), '/');
                $introVideoDisk = (string) ($request->input('intro_video_disk') ?: $introVideoDisk);
            } elseif ($introVideoPath && preg_match('/(youtube\.com|youtu\.be|vimeo\.com)/i', $introVideoPath)) {
                $introVideoPath = null;
                $introVideoDisk = null;
            }

            if ($isAdmin && in_array($request->input('status'), ['draft', 'pending', 'published', 'archived'], true)) {
                $newStatus = $request->input('status');
            } else {
                $newStatus = $request->input('status') === 'published' ? 'pending' : 'draft';

                if ($originalStatus === 'published' || $originalStatus === 'pending') {
                    if ($newStatus !== 'draft') {
                        $newStatus = 'pending';
                    }
                }
            }

            $updatePayload = [
                'course_type' => in_array($request->input('course_type'), ['course', 'quiz', 'test_series'], true) ? $request->input('course_type') : ($course->course_type ?? 'course'),
                'delivery_mode' => in_array($request->input('delivery_mode'), ['online', 'face_to_face', 'hybrid'], true) ? $request->input('delivery_mode') : ($course->delivery_mode ?? 'online'),
                'default_branch_id' => $request->filled('default_branch_id') ? (int) $request->input('default_branch_id') : null,
                'default_venue_id' => $request->filled('default_venue_id') ? (int) $request->input('default_venue_id') : null,
                'duration_label' => $request->input('duration_label'),
                'drip_enabled' => filter_var($request->input('drip_enabled', $course->drip_enabled), FILTER_VALIDATE_BOOLEAN),
                'title' => $request->title,
                'description' => $request->description,
                'featured_image' => $featuredImagePath,
                'intro_video' => $introVideoPath,
                'intro_video_disk' => $introVideoPath ? $introVideoDisk : null,
                'visibility' => $request->visibility,
                'public_course' => filter_var($request->input('public_course', false), FILTER_VALIDATE_BOOLEAN),
                'max_students' => filter_var($request->input('public_course', false), FILTER_VALIDATE_BOOLEAN) ? null : $request->max_students,
                'difficulty' => $request->difficulty,
                'schedule_enabled' => filter_var($request->input('schedule_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'schedule_date' => filter_var($request->input('schedule_enabled', false), FILTER_VALIDATE_BOOLEAN) ? $request->schedule_date : null,
                'course_category_id' => $categoryModel?->id,
                'course_subcategory_id' => $subcategoryModel?->id,
                'course_language_id' => $languageModel?->id,
                'category' => $categoryLabel,
                'language' => $languageLabel,
                'tags' => $request->tags,
                'requirements'   => $request->requirements,
                'objectives'     => $request->objectives,
                'seo_title' => $request->input('seo_title', $course->seo_title),
                'seo_description' => $request->input('seo_description', $course->seo_description),
                'seo_tags' => $request->input('seo_tags', $course->seo_tags),
                'marketing_copy' => is_array($request->input('marketing_copy')) ? $request->input('marketing_copy') : $course->marketing_copy,
                'status'         => $newStatus,
                'engine_sync_status' => 'queued',
                'is_live_course' => filter_var($request->input('is_live_course', false), FILTER_VALIDATE_BOOLEAN),
                'attendance_threshold' => max(0, min(100, (int) ($request->input('attendance_threshold', 75) ?? 75))),
                'allow_online_f2f_payment' => filter_var($request->input('allow_online_f2f_payment', false), FILTER_VALIDATE_BOOLEAN),
            ];
            if ($isAdmin) {
                $updatePayload['f2f_commission_enabled'] = filter_var($request->input('f2f_commission_enabled', false), FILTER_VALIDATE_BOOLEAN);
            }

            // Pricing & co-instructor / team assignment are strictly protected from co-editors
            if ($canManagePricingAndTeam) {
                $updatePayload['pricing_model'] = $request->pricing_model;
                $updatePayload['price_currency'] = normalize_currency_code(
                    $request->input('price_currency', $course->price_currency ?? base_currency_code()),
                    base_currency_code()
                );
                $updatePayload['regular_price'] = $request->pricing_model === 'paid' ? $request->regular_price : null;
                $updatePayload['sale_price'] = $request->pricing_model === 'paid' ? $request->sale_price : null;
                $updatePayload['has_discount'] = filter_var($request->input('has_discount', false), FILTER_VALIDATE_BOOLEAN);
                $updatePayload['discount_amount'] = (float) ($request->input('discount_amount', 0) ?: 0);
                if ($isAdmin && $request->filled('instructor_id')) {
                    $updatePayload['instructor_id'] = (int) $request->input('instructor_id');
                }
                if ($request->has('assistant_instructor_id')) {
                    $updatePayload['assistant_instructor_id'] = $request->filled('assistant_instructor_id')
                        ? (int) $request->input('assistant_instructor_id')
                        : null;
                }
            }

            $course->update($updatePayload);

            if ($canManagePricingAndTeam && ($request->has('co_instructors') || $request->boolean('co_instructors_present'))) {
                $this->syncCoInstructors($course, $request->input('co_instructors', []));
            }
            if ($request->has('faqs') || $request->boolean('faqs_present')) {
                $this->syncFaqs($course, $request->input('faqs', []));
            }

            $existingTopicIds = $course->topics->pluck('id')->toArray();
            $existingLessonIds = $course->topics->flatMap->lessons->pluck('id')->toArray();
            $existingQuizIds = $course->topics->flatMap->quizzes->pluck('id')->toArray();
            $existingAssignmentIds = $course->topics->flatMap->assignments->pluck('id')->toArray();
            $existingQuestionIds = $course->topics->flatMap->quizzes->flatMap->questions->pluck('id')->toArray();
            $existingAssignmentFileIds = $course->topics->flatMap->assignments->flatMap->files->pluck('id')->toArray();

            $requestTopicIds = [];
            $requestLessonIds = [];
            $requestQuizIds = [];
            $requestAssignmentIds = [];
            $requestQuestionIds = [];
            $requestAssignmentFileIds = [];

            if ($request->has('topics') && is_array($request->topics)) {
                foreach ($request->topics as $topicIndex => $topicData) {
                    $topicId = $topicData['id'] ?? null;

                    $topicIsFree = array_key_exists('is_free', $topicData)
                        ? filter_var($topicData['is_free'], FILTER_VALIDATE_BOOLEAN)
                        : (bool) ($topic->is_free ?? true);
                    $topicPrice = $topicIsFree ? 0 : max(0, (float) ($topicData['price'] ?? 0));
                    if ($topicPrice <= 0) {
                        $topicIsFree = true;
                    }

                    if ($topicId && CourseTopic::where('id', $topicId)->where('course_id', $course->id)->exists()) {
                        $topic = CourseTopic::find($topicId);
                        $topic->update([
                            'title' => $topicData['title'] ?? '',
                            'description' => $topicData['description'] ?? null,
                            'is_free' => $topicIsFree,
                            'price' => $topicPrice,
                            'drip_days' => isset($topicData['drip_days']) && $topicData['drip_days'] !== '' ? max(0, (int) $topicData['drip_days']) : null,
                            'drip_date' => ! empty($topicData['drip_date']) ? $topicData['drip_date'] : null,
                            'completion_rule' => $topicData['completion_rule'] ?? ($topic->completion_rule ?? 'all_items'),
                            'unlock_rule' => $this->decodeJsonField($topicData['unlock_rule'] ?? null),
                            'xp_points' => max(0, (int) ($topicData['xp_points'] ?? ($topic->xp_points ?? 20))),
                            'order' => $topicIndex,
                        ]);
                    } else {
                        $topic = CourseTopic::create([
                            'course_id' => $course->id,
                            'title' => $topicData['title'] ?? '',
                            'description' => $topicData['description'] ?? null,
                            'is_free' => $topicIsFree,
                            'price' => $topicPrice,
                            'drip_days' => isset($topicData['drip_days']) && $topicData['drip_days'] !== '' ? max(0, (int) $topicData['drip_days']) : null,
                            'drip_date' => ! empty($topicData['drip_date']) ? $topicData['drip_date'] : null,
                            'completion_rule' => $topicData['completion_rule'] ?? 'all_items',
                            'unlock_rule' => $this->decodeJsonField($topicData['unlock_rule'] ?? null),
                            'xp_points' => max(0, (int) ($topicData['xp_points'] ?? 20)),
                            'order' => $topicIndex,
                        ]);
                    }

                    $requestTopicIds[] = $topic->id;

                    if (isset($topicData['lessons']) && is_array($topicData['lessons'])) {
                        foreach ($topicData['lessons'] as $lessonIndex => $lessonData) {
                            $lessonId = $lessonData['id'] ?? null;
                            $existingLesson = $lessonId ? Lesson::find($lessonId) : null;
                            $lessonVideoPath = null;
                            $lessonVideoUrl = null;
                            $storageDisk = $existingLesson?->storage_disk ?? 'public';
                            $hlsStatus = $existingLesson?->hls_status;
                            $hlsManifestPath = $existingLesson?->hls_manifest_path;
                            $shouldTranscode = false;

                            $videoType = $lessonData['video_type'] ?? 'url';
                            $isLiveLesson = $videoType === 'live';
                            $isSovereignVideo = in_array($videoType, ['upload', 'rustfs'], true);
                            $isMoodleLesson = $videoType === 'moodle';

                            if (!$isLiveLesson && $isSovereignVideo) {
                                $videoFile = null;
                                $simpleKey = "lesson_video_{$topicIndex}_{$lessonIndex}";

                                if ($request->hasFile($simpleKey)) {
                                    $videoFile = $request->file($simpleKey);
                                } elseif ($request->hasFile("topics.{$topicIndex}.lessons.{$lessonIndex}.video_file")) {
                                    $videoFile = $request->file("topics.{$topicIndex}.lessons.{$lessonIndex}.video_file");
                                } else {
                                    $allFiles = $request->allFiles();
                                    if (isset($allFiles[$simpleKey])) {
                                        $videoFile = $allFiles[$simpleKey];
                                    } elseif (isset($allFiles['topics'][$topicIndex]['lessons'][$lessonIndex]['video_file'])) {
                                        $videoFile = $allFiles['topics'][$topicIndex]['lessons'][$lessonIndex]['video_file'];
                                    }
                                }

                                if ($videoFile && $videoFile instanceof \Illuminate\Http\UploadedFile) {
                                    if ($existingLesson && $existingLesson->video_path) {
                                        app(RustFsMediaService::class)->deleteLessonMedia(
                                            $existingLesson->storage_disk,
                                            $existingLesson->video_path,
                                            $existingLesson->id
                                        );
                                    }
                                    $uploaded = $this->fileUploadService->uploadSovereignLessonVideo($videoFile);
                                    $lessonVideoPath = $uploaded['path'];
                                    $storageDisk = $uploaded['disk'];
                                    $hlsStatus = 'pending';
                                    $hlsManifestPath = null;
                                    $shouldTranscode = true;
                                } elseif (!empty($lessonData['video_path'])) {
                                    $rawPath = trim((string) $lessonData['video_path']);
                                    $rawPath = preg_replace('#^https?://[^/]+/#i', '', $rawPath) ?? $rawPath;
                                    $incomingPath = ltrim((string) preg_replace('#^storage/#i', '', ltrim($rawPath, '/')), '/');
                                    $incomingDisk = (string) ($lessonData['storage_disk'] ?? $storageDisk);
                                    if ($existingLesson && $existingLesson->video_path !== $incomingPath) {
                                        $hlsStatus = 'pending';
                                        $hlsManifestPath = null;
                                        $shouldTranscode = true;
                                    } elseif (! $existingLesson) {
                                        $hlsStatus = 'pending';
                                        $shouldTranscode = true;
                                    }
                                    $lessonVideoPath = $incomingPath;
                                    $storageDisk = $incomingDisk;
                                } elseif ($existingLesson) {
                                    $lessonVideoPath = $existingLesson->video_path;
                                }
                            } elseif (!$isLiveLesson) {
                                $lessonVideoUrl = $lessonData['video_url'] ?? ($lessonData['moodle_launch_url'] ?? null);
                            }

                            $lessonPayload = [
                                'course_topic_id'   => $topic->id,
                                'title'             => $lessonData['title'] ?? '',
                                'lesson_type'       => $lessonData['lesson_type'] ?? ($isLiveLesson ? 'live' : ($isMoodleLesson || $videoType === 'interactive' ? 'interactive' : (in_array($videoType, ['rich_page', 'forum', 'table', 'board', 'checklist'], true) ? $videoType : 'video'))),
                                'description'       => $lessonData['description'] ?? null,
                                'content_text'      => $lessonData['content_text'] ?? null,
                                'interactive_config' => $this->decodeJsonField($lessonData['interactive_config'] ?? null),
                                'video_type'        => $videoType,
                                'video_url'         => $isLiveLesson ? null : $lessonVideoUrl,
                                'video_path'        => ($isLiveLesson || $isMoodleLesson) ? null : $lessonVideoPath,
                                'storage_disk'      => $storageDisk,
                                'hls_manifest_path' => $isSovereignVideo ? $hlsManifestPath : null,
                                'hls_status'        => $isSovereignVideo ? $hlsStatus : null,
                                'moodle_course_id'  => $isMoodleLesson ? ($lessonData['moodle_course_id'] ?? null) : null,
                                'moodle_cmid'       => $isMoodleLesson ? ($lessonData['moodle_cmid'] ?? null) : null,
                                'moodle_launch_url' => $isMoodleLesson ? ($lessonData['moodle_launch_url'] ?? $lessonVideoUrl) : null,
                                'duration'          => $lessonData['duration'] ?? null,
                                'completion_rule'   => $lessonData['completion_rule'] ?? 'manual',
                                'min_quiz_pass_score' => isset($lessonData['min_quiz_pass_score']) && $lessonData['min_quiz_pass_score'] !== '' ? (int) $lessonData['min_quiz_pass_score'] : null,
                                'xp_points'         => max(0, (int) ($lessonData['xp_points'] ?? 10)),
                                'is_preview'        => filter_var($lessonData['is_preview'] ?? false, FILTER_VALIDATE_BOOLEAN),
                                'is_free'           => filter_var($lessonData['is_free'] ?? false, FILTER_VALIDATE_BOOLEAN),
                                'drip_days'         => isset($lessonData['drip_days']) && $lessonData['drip_days'] !== '' ? max(0, (int) $lessonData['drip_days']) : null,
                                'drip_date'         => ! empty($lessonData['drip_date']) ? $lessonData['drip_date'] : null,
                                'is_live'           => $isLiveLesson,
                                'order'             => $lessonIndex,
                            ];

                            if ($existingLesson && $existingLesson->topic->course_id === $course->id) {
                                $existingLesson->update($lessonPayload);
                                $lesson = $existingLesson;
                            } else {
                                $lesson = Lesson::create($lessonPayload);
                            }

                            if ($shouldTranscode && $lesson->video_path) {
                                TranscodeLessonVideoToHlsJob::dispatch($lesson->id);
                            }

                            $this->syncLessonAttachments($request, $lesson, $topicIndex, $lessonIndex, $lessonData);

                            $requestLessonIds[] = $lesson->id;
                        }
                    }

                    if (isset($topicData['quizzes']) && is_array($topicData['quizzes'])) {
                        foreach ($topicData['quizzes'] as $quizIndex => $quizData) {
                            $quizId = $quizData['id'] ?? null;

                            if ($quizId && $quiz = Quiz::find($quizId)) {
                                if ($quiz->topic->course_id === $course->id) {
                                    $quiz->update([
                                        'course_topic_id' => $topic->id,
                                        'question_bank_id' => ! empty($quizData['question_bank_id']) ? (int) $quizData['question_bank_id'] : null,
                                        'random_questions_count' => ! empty($quizData['random_questions_count']) ? (int) $quizData['random_questions_count'] : null,
                                        'shuffle_questions' => filter_var($quizData['shuffle_questions'] ?? true, FILTER_VALIDATE_BOOLEAN),
                                        'max_attempts' => max(1, (int) ($quizData['max_attempts'] ?? 3)),
                                        'title' => $quizData['title'] ?? '',
                                        'description' => $quizData['description'] ?? null,
                                        'passing_score' => $quizData['passing_score'] ?? 60,
                                        'time_limit' => $quizData['time_limit'] ?? null,
                                        'completion_rule' => $quizData['completion_rule'] ?? 'pass_grade',
                                        'xp_points' => max(0, (int) ($quizData['xp_points'] ?? 25)),
                                        'order' => $quizIndex,
                                    ]);

                                    $this->upsertQuizQuestions($quiz, $quizData['questions'] ?? [], $requestQuestionIds, true);
                                } else {
                                    $quiz = Quiz::create([
                                        'course_topic_id' => $topic->id,
                                        'question_bank_id' => ! empty($quizData['question_bank_id']) ? (int) $quizData['question_bank_id'] : null,
                                        'random_questions_count' => ! empty($quizData['random_questions_count']) ? (int) $quizData['random_questions_count'] : null,
                                        'shuffle_questions' => filter_var($quizData['shuffle_questions'] ?? true, FILTER_VALIDATE_BOOLEAN),
                                        'max_attempts' => max(1, (int) ($quizData['max_attempts'] ?? 3)),
                                        'title' => $quizData['title'] ?? '',
                                        'description' => $quizData['description'] ?? null,
                                        'passing_score' => $quizData['passing_score'] ?? 60,
                                        'time_limit' => $quizData['time_limit'] ?? null,
                                        'completion_rule' => $quizData['completion_rule'] ?? 'pass_grade',
                                        'xp_points' => max(0, (int) ($quizData['xp_points'] ?? 25)),
                                        'order' => $quizIndex,
                                    ]);

                                    $this->upsertQuizQuestions($quiz, $quizData['questions'] ?? [], $requestQuestionIds, false);
                                }
                            } else {
                                $quiz = Quiz::create([
                                    'course_topic_id' => $topic->id,
                                    'question_bank_id' => ! empty($quizData['question_bank_id']) ? (int) $quizData['question_bank_id'] : null,
                                    'random_questions_count' => ! empty($quizData['random_questions_count']) ? (int) $quizData['random_questions_count'] : null,
                                    'shuffle_questions' => filter_var($quizData['shuffle_questions'] ?? true, FILTER_VALIDATE_BOOLEAN),
                                    'max_attempts' => max(1, (int) ($quizData['max_attempts'] ?? 3)),
                                    'title' => $quizData['title'] ?? '',
                                    'description' => $quizData['description'] ?? null,
                                    'passing_score' => $quizData['passing_score'] ?? 60,
                                    'time_limit' => $quizData['time_limit'] ?? null,
                                    'completion_rule' => $quizData['completion_rule'] ?? 'pass_grade',
                                    'xp_points' => max(0, (int) ($quizData['xp_points'] ?? 25)),
                                    'order' => $quizIndex,
                                ]);

                                $this->upsertQuizQuestions($quiz, $quizData['questions'] ?? [], $requestQuestionIds, false);
                            }

                            $requestQuizIds[] = $quiz->id;
                        }
                    }

                    if (isset($topicData['assignments']) && is_array($topicData['assignments'])) {
                        foreach ($topicData['assignments'] as $assignmentIndex => $assignmentData) {
                            $assignmentId = $assignmentData['id'] ?? null;

                            if ($assignmentId && $assignment = Assignment::find($assignmentId)) {
                                if ($assignment->topic->course_id === $course->id) {
                                    $assignment->update([
                                        'course_topic_id' => $topic->id,
                                        'title' => $assignmentData['title'] ?? '',
                                        'description' => $assignmentData['description'] ?? null,
                                        'instructions' => $assignmentData['instructions'] ?? null,
                                        'rubric' => $this->decodeJsonField($assignmentData['rubric'] ?? null),
                                        'max_score' => max(1, (int) ($assignmentData['max_score'] ?? 100)),
                                        'completion_rule' => $assignmentData['completion_rule'] ?? 'submit',
                                        'xp_points' => max(0, (int) ($assignmentData['xp_points'] ?? 30)),
                                        'order' => $assignmentIndex,
                                    ]);

                                    $existingAssignmentFileIds = $assignment->files->pluck('id')->toArray();
                                    $requestAssignmentFileIdsForAssignment = [];

                                    if (isset($assignmentData['existing_files']) && is_array($assignmentData['existing_files'])) {
                                        foreach ($assignmentData['existing_files'] as $existingFile) {
                                            $fileId = $existingFile['id'] ?? null;

                                            if ($fileId && AssignmentFile::where('id', $fileId)->where('assignment_id', $assignment->id)->exists()) {
                                                $requestAssignmentFileIdsForAssignment[] = $fileId;
                                                $requestAssignmentFileIds[] = $fileId;
                                            } elseif (!empty($existingFile['url'])) {
                                                $url = $existingFile['url'];
                                                $filePath = str_replace(asset('storage/'), '', $url);
                                                $filePath = str_replace(asset(''), '', $filePath);
                                                $filePath = ltrim($filePath, '/');

                                                [$fileSize, $mimeType] = $this->publicDiskFileMeta($filePath);

                                                $newFile = AssignmentFile::create([
                                                    'assignment_id' => $assignment->id,
                                                    'file_path' => $filePath,
                                                    'original_filename' => $existingFile['name'] ?? basename($filePath),
                                                    'file_size' => $fileSize,
                                                    'mime_type' => $mimeType,
                                                ]);

                                                $requestAssignmentFileIdsForAssignment[] = $newFile->id;
                                                $requestAssignmentFileIds[] = $newFile->id;
                                            }
                                        }
                                    }

                                    $assignmentFiles = [];
                                    $allFiles = $request->allFiles();
                                    $fileIndex = 0;

                                    while (true) {
                                        $simpleKey = "assignment_file_{$topicIndex}_{$assignmentIndex}_{$fileIndex}";
                                        if (isset($allFiles[$simpleKey]) && $allFiles[$simpleKey] instanceof \Illuminate\Http\UploadedFile) {
                                            $assignmentFiles[] = $allFiles[$simpleKey];
                                            $fileIndex++;
                                        } else {
                                            break;
                                        }
                                    }

                                    if (empty($assignmentFiles)) {
                                        $nestedKey = "topics.{$topicIndex}.assignments.{$assignmentIndex}.files";
                                        if ($request->hasFile($nestedKey)) {
                                            $files = $request->file($nestedKey);
                                            if (!is_array($files)) {
                                                $files = [$files];
                                            }
                                            $assignmentFiles = array_merge($assignmentFiles, $files);
                                        } elseif (isset($allFiles['topics'][$topicIndex]['assignments'][$assignmentIndex]['files'])) {
                                            $files = $allFiles['topics'][$topicIndex]['assignments'][$assignmentIndex]['files'];
                                            if (!is_array($files)) {
                                                $files = [$files];
                                            }
                                            $assignmentFiles = array_merge($assignmentFiles, $files);
                                        }
                                    }

                                    foreach ($assignmentFiles as $file) {
                                        if ($file instanceof \Illuminate\Http\UploadedFile) {
                                            $fileData = $this->fileUploadService->uploadAssignmentFile($file);

                                            $newFile = AssignmentFile::create([
                                                'assignment_id' => $assignment->id,
                                                'file_path' => $fileData['file_path'],
                                                'original_filename' => $fileData['original_filename'],
                                                'file_size' => $fileData['file_size'],
                                                'mime_type' => $fileData['mime_type'],
                                            ]);

                                            $requestAssignmentFileIdsForAssignment[] = $newFile->id;
                                            $requestAssignmentFileIds[] = $newFile->id;
                                        }
                                    }

                                    $filesToDelete = array_diff($existingAssignmentFileIds, $requestAssignmentFileIdsForAssignment);
                                    if (!empty($filesToDelete)) {
                                        $filesToDeleteRecords = AssignmentFile::whereIn('id', $filesToDelete)->get();
                                        foreach ($filesToDeleteRecords as $fileToDelete) {
                                            $this->fileUploadService->deleteFile($fileToDelete->file_path);
                                        }
                                        AssignmentFile::whereIn('id', $filesToDelete)->delete();
                                    }
                                } else {
                                    $assignment = Assignment::create([
                                        'course_topic_id' => $topic->id,
                                        'title' => $assignmentData['title'] ?? '',
                                        'description' => $assignmentData['description'] ?? null,
                                        'instructions' => $assignmentData['instructions'] ?? null,
                                        'order' => $assignmentIndex,
                                    ]);

                                    if (isset($assignmentData['existing_files']) && is_array($assignmentData['existing_files'])) {
                                        foreach ($assignmentData['existing_files'] as $existingFile) {
                                            if (!empty($existingFile['url'])) {
                                                $url = $existingFile['url'];
                                                $filePath = str_replace(asset('storage/'), '', $url);
                                                $filePath = str_replace(asset(''), '', $filePath);
                                                $filePath = ltrim($filePath, '/');

                                                [$fileSize, $mimeType] = $this->publicDiskFileMeta($filePath);

                                                $newFile = AssignmentFile::create([
                                                    'assignment_id' => $assignment->id,
                                                    'file_path' => $filePath,
                                                    'original_filename' => $existingFile['name'] ?? basename($filePath),
                                                    'file_size' => $fileSize,
                                                    'mime_type' => $mimeType,
                                                ]);

                                                $requestAssignmentFileIds[] = $newFile->id;
                                            }
                                        }
                                    }

                                    $assignmentFiles = [];
                                    $allFiles = $request->allFiles();
                                    $fileIndex = 0;

                                    while (true) {
                                        $simpleKey = "assignment_file_{$topicIndex}_{$assignmentIndex}_{$fileIndex}";
                                        if (isset($allFiles[$simpleKey]) && $allFiles[$simpleKey] instanceof \Illuminate\Http\UploadedFile) {
                                            $assignmentFiles[] = $allFiles[$simpleKey];
                                            $fileIndex++;
                                        } else {
                                            break;
                                        }
                                    }

                                    if (empty($assignmentFiles)) {
                                        $nestedKey = "topics.{$topicIndex}.assignments.{$assignmentIndex}.files";
                                        if ($request->hasFile($nestedKey)) {
                                            $files = $request->file($nestedKey);
                                            if (!is_array($files)) {
                                                $files = [$files];
                                            }
                                            $assignmentFiles = array_merge($assignmentFiles, $files);
                                        } elseif (isset($allFiles['topics'][$topicIndex]['assignments'][$assignmentIndex]['files'])) {
                                            $files = $allFiles['topics'][$topicIndex]['assignments'][$assignmentIndex]['files'];
                                            if (!is_array($files)) {
                                                $files = [$files];
                                            }
                                            $assignmentFiles = array_merge($assignmentFiles, $files);
                                        }
                                    }

                                    foreach ($assignmentFiles as $file) {
                                        if ($file instanceof \Illuminate\Http\UploadedFile) {
                                            $fileData = $this->fileUploadService->uploadAssignmentFile($file);

                                            $newFile = AssignmentFile::create([
                                                'assignment_id' => $assignment->id,
                                                'file_path' => $fileData['file_path'],
                                                'original_filename' => $fileData['original_filename'],
                                                'file_size' => $fileData['file_size'],
                                                'mime_type' => $fileData['mime_type'],
                                            ]);

                                            $requestAssignmentFileIds[] = $newFile->id;
                                        }
                                    }
                                }
                            } else {
                                $assignment = Assignment::create([
                                    'course_topic_id' => $topic->id,
                                    'title' => $assignmentData['title'] ?? '',
                                    'description' => $assignmentData['description'] ?? null,
                                    'instructions' => $assignmentData['instructions'] ?? null,
                                    'rubric' => $this->decodeJsonField($assignmentData['rubric'] ?? null),
                                    'max_score' => max(1, (int) ($assignmentData['max_score'] ?? 100)),
                                    'completion_rule' => $assignmentData['completion_rule'] ?? 'submit',
                                    'xp_points' => max(0, (int) ($assignmentData['xp_points'] ?? 30)),
                                    'order' => $assignmentIndex,
                                ]);


                                if (isset($assignmentData['existing_files']) && is_array($assignmentData['existing_files'])) {
                                    foreach ($assignmentData['existing_files'] as $existingFile) {
                                        if (!empty($existingFile['url'])) {
                                            $url = $existingFile['url'];
                                            $filePath = str_replace(asset('storage/'), '', $url);
                                            $filePath = str_replace(asset(''), '', $filePath);
                                            $filePath = ltrim($filePath, '/');

                                            [$fileSize, $mimeType] = $this->publicDiskFileMeta($filePath);

                                            $newFile = AssignmentFile::create([
                                                'assignment_id' => $assignment->id,
                                                'file_path' => $filePath,
                                                'original_filename' => $existingFile['name'] ?? basename($filePath),
                                                'file_size' => $fileSize,
                                                'mime_type' => $mimeType,
                                            ]);

                                            $requestAssignmentFileIds[] = $newFile->id;
                                        }
                                    }
                                }

                                $assignmentFiles = [];
                                $allFiles = $request->allFiles();
                                $fileIndex = 0;

                                while (true) {
                                    $simpleKey = "assignment_file_{$topicIndex}_{$assignmentIndex}_{$fileIndex}";
                                    if (isset($allFiles[$simpleKey]) && $allFiles[$simpleKey] instanceof \Illuminate\Http\UploadedFile) {
                                        $assignmentFiles[] = $allFiles[$simpleKey];
                                        $fileIndex++;
                                    } else {
                                        break;
                                    }
                                }

                                if (empty($assignmentFiles)) {
                                    $nestedKey = "topics.{$topicIndex}.assignments.{$assignmentIndex}.files";
                                    if ($request->hasFile($nestedKey)) {
                                        $files = $request->file($nestedKey);
                                        if (!is_array($files)) {
                                            $files = [$files];
                                        }
                                        $assignmentFiles = array_merge($assignmentFiles, $files);
                                    } elseif (isset($allFiles['topics'][$topicIndex]['assignments'][$assignmentIndex]['files'])) {
                                        $files = $allFiles['topics'][$topicIndex]['assignments'][$assignmentIndex]['files'];
                                        if (!is_array($files)) {
                                            $files = [$files];
                                        }
                                        $assignmentFiles = array_merge($assignmentFiles, $files);
                                    }
                                }

                                foreach ($assignmentFiles as $file) {
                                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                                        $fileData = $this->fileUploadService->uploadAssignmentFile($file);

                                        $newFile = AssignmentFile::create([
                                            'assignment_id' => $assignment->id,
                                            'file_path' => $fileData['file_path'],
                                            'original_filename' => $fileData['original_filename'],
                                            'file_size' => $fileData['file_size'],
                                            'mime_type' => $fileData['mime_type'],
                                        ]);

                                        $requestAssignmentFileIds[] = $newFile->id;
                                    }
                                }
                            }

                            $requestAssignmentIds[] = $assignment->id;
                        }
                    }
                }
            }

            $lessonsToDelete = array_diff($existingLessonIds, $requestLessonIds);
            if (!empty($lessonsToDelete)) {
                $lessonsToDeleteRecords = Lesson::whereIn('id', $lessonsToDelete)
                    ->whereHas('topic', function ($q) use ($course) {
                        $q->where('course_id', $course->id);
                    })->get();
                foreach ($lessonsToDeleteRecords as $lesson) {
                    app(RustFsMediaService::class)->deleteLessonMedia(
                        $lesson->storage_disk,
                        $lesson->video_path,
                        $lesson->id
                    );
                }
                Lesson::whereIn('id', $lessonsToDelete)
                    ->whereHas('topic', function ($q) use ($course) {
                        $q->where('course_id', $course->id);
                    })->delete();
            }

            $quizzesToDelete = array_diff($existingQuizIds, $requestQuizIds);
            if (!empty($quizzesToDelete)) {
                Quiz::whereIn('id', $quizzesToDelete)
                    ->whereHas('topic', function ($q) use ($course) {
                        $q->where('course_id', $course->id);
                    })->delete();
            }

            $assignmentsToDelete = array_diff($existingAssignmentIds, $requestAssignmentIds);
            if (!empty($assignmentsToDelete)) {
                $assignmentsToDeleteRecords = Assignment::whereIn('id', $assignmentsToDelete)
                    ->whereHas('topic', function ($q) use ($course) {
                        $q->where('course_id', $course->id);
                    })->with('files')->get();
                foreach ($assignmentsToDeleteRecords as $assignment) {
                    foreach ($assignment->files as $file) {
                        $this->fileUploadService->deleteFile($file->file_path);
                    }
                }
                Assignment::whereIn('id', $assignmentsToDelete)
                    ->whereHas('topic', function ($q) use ($course) {
                        $q->where('course_id', $course->id);
                    })->delete();
            }

            $topicsToDelete = array_diff($existingTopicIds, $requestTopicIds);
            if (!empty($topicsToDelete)) {
                CourseTopic::whereIn('id', $topicsToDelete)
                    ->where('course_id', $course->id)
                    ->delete();
            }

            DB::commit();

            try {
                SyncCourseToEngineJob::dispatch($course->id);
                foreach ($course->topics()->with('quizzes')->get() as $syncedTopic) {
                    foreach ($syncedTopic->quizzes as $syncedQuiz) {
                        ProvisionQuizToEngineJob::dispatch($syncedQuiz->id);
                    }
                }
            } catch (\Throwable $syncEx) {
                Log::warning('Post-commit Sovereign Engine sync dispatch failed on update', [
                    'course_id' => $course->id,
                    'error' => $syncEx->getMessage(),
                ]);
            }

            if ($newStatus !== 'draft') {
                $this->notifyCourseUpdate($course, $user);
            }

            if ($course->status === 'published') {
                $successMessage = 'Course updated and published successfully!';
            } elseif ($course->status === 'pending') {
                $successMessage = 'Course updated successfully! Changes are pending admin approval.';
            } else {
                $successMessage = 'Course draft updated successfully!';
            }

            $redirectUrl = $isAdmin ? route('admin.courses.index') : route('instructor.courses');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMessage,
                    'redirect_url' => $redirectUrl,
                    'course' => [
                        'id' => $course->id,
                        'title' => $course->title,
                        'status' => $course->status,
                        'url' => $redirectUrl,
                    ],
                ], 200);
            }

            return redirect()->to($redirectUrl)
                ->with('success', $successMessage);

        } catch (ValidationException $e) {
            DB::rollBack();

            if (isset($featuredImagePath) && $featuredImagePath !== $course->featured_image) {
                $this->fileUploadService->deleteFile($featuredImagePath);
            }
            if (isset($introVideoPath) && $introVideoPath !== $course->intro_video) {
                $this->fileUploadService->deleteFile($introVideoPath);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors(),
                ], 422);
            }

            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            if (isset($featuredImagePath) && $featuredImagePath !== $course->featured_image) {
                $this->fileUploadService->deleteFile($featuredImagePath);
            }
            if (isset($introVideoPath) && $introVideoPath !== $course->intro_video) {
                $this->fileUploadService->deleteFile($introVideoPath);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update course: ' . $e->getMessage(),
                    'error' => config('app.debug') ? $e->getMessage() : 'An error occurred. Please try again.',
                ], 422);
            }

            return back()
                ->withInput()
                ->with('error', 'Failed to update course. Please try again.');
        }
    }

    /**
     * Notify course update.
     */
    protected function notifyCourseUpdate(Course $course, User $instructor): void
    {
        $emailPreferences = settings('email.preferences', []);

        if (empty($emailPreferences['course_update_digest'])) {
            return;
        }

        if (!$this->notificationPreferenceService->prefers($instructor, 'course_updates')) {
            return;
        }

        $course->loadMissing('instructor');

        $enrollments = $course->enrollments()
            ->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED])
            ->with('user.notificationSettings')
            ->get()
            ->filter(function (Enrollment $enrollment) {
                $student = $enrollment->user;

                if (!$student) {
                    return false;
                }

                return $this->notificationPreferenceService->prefers($student, 'course_updates');
            })
            ->unique('user_id');

        foreach ($enrollments as $enrollment) {
            $student = $enrollment->user;

            if (!$student || empty($student->email)) {
                continue;
            }

            try {
                Mail::to($student->email)->send(new CourseUpdatedMail(
                    $course,
                    $instructor,
                    sprintf('%s just refreshed the course content. Log in to explore the latest updates.', $instructor->name),
                    now(),
                    $student->name
                ));
            } catch (\Throwable $e) {
                \Log::error("Course updated notification email failed for student ID {$student->id}: " . $e->getMessage());
            }
        }
    }

    /**
     * Builder form data.
     */
    private function builderFormData(?Course $course = null): array
    {
        $categoryOptions = CourseCategory::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['subcategories' => fn ($q) => $q->orderBy('display_order')->orderBy('name')])
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $subcategoryOptions = CourseCategory::query()
            ->where('is_active', true)
            ->whereNotNull('parent_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug']);

        $languageOptions = CourseLanguage::query()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $user = Auth::user();
        $extraInstructorIds = array_values(array_filter([
            $course?->instructor_id,
            $course?->assistant_instructor_id,
            $user?->role === 'admin' ? $user->id : null,
        ]));

        return [
            'categoryOptions' => $categoryOptions,
            'subcategoryOptions' => $subcategoryOptions,
            'languageOptions' => $languageOptions,
            'selectedCategoryId' => old('course_category_id', $course?->course_category_id),
            'selectedSubcategoryId' => old('course_subcategory_id', $course?->course_subcategory_id),
            'selectedLanguageId' => old('course_language_id', $course?->course_language_id),
            'selectedCategoryLabel' => old('category_label', $course?->category),
            'selectedLanguageLabel' => old('language_label', $course?->language),
            'isAdminBuilder' => $user?->role === 'admin',
            'canManagePricingAndTeam' => $course ? $course->canUserManagePricingAndTeam($user) : true,
            'instructorsList' => User::query()
                ->where(function ($q) use ($extraInstructorIds) {
                    $q->where(function ($inner) {
                        $inner->where('role', 'instructor')
                            ->where('is_approved', true);
                    });
                    if (! empty($extraInstructorIds)) {
                        $q->orWhereIn('id', $extraInstructorIds);
                    }
                })
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role']),
            'questionBanks' => QuestionBank::query()
                ->when($user && $user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id))
                ->orderBy('title')
                ->get(['id', 'title', 'subject']),
            'campusBranches' => \App\Models\Branch::withoutGlobalScope('branch')
                ->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'campusVenues' => \App\Models\Venue::withoutGlobalScope('branch')
                ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'branch_id']),
        ];
    }

    /**
     * Resolve taxonomy selections.
     */
    private function resolveTaxonomySelections(Request $request): array
    {
        $category = null;
        $subcategory = null;
        $language = null;

        if ($request->filled('course_subcategory_id')) {
            $subcategory = CourseCategory::find($request->input('course_subcategory_id'));
        }

        if ($request->filled('course_category_id')) {
            $category = CourseCategory::find($request->input('course_category_id'));
        } elseif ($subcategory && $subcategory->parent_id) {
            $category = CourseCategory::find($subcategory->parent_id);
        }

        if ($request->filled('course_language_id')) {
            $language = CourseLanguage::find($request->input('course_language_id'));
        }

        $categoryLabel = $category?->name ?? $request->input('category_label') ?? $request->input('category');
        $languageLabel = $language?->name ?? $request->input('language_label') ?? $request->input('language');

        $categoryLabel = $categoryLabel !== null ? trim($categoryLabel) : null;
        $languageLabel = $languageLabel !== null ? trim($languageLabel) : null;

        if ($categoryLabel === '') {
            $categoryLabel = null;
        }

        if ($languageLabel === '') {
            $languageLabel = null;
        }

        return [
            'category' => $category,
            'subcategory' => $subcategory,
            'categoryLabel' => $categoryLabel,
            'language' => $language,
            'languageLabel' => $languageLabel,
        ];
    }

    /**
     * Public disk file meta.
     */
    private function publicDiskFileMeta(string $path): array
    {
        $size = 0;
        $mimeType = 'application/octet-stream';

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            $size = $disk->size($path);

            try {
                $mimeType = $disk->mimeType($path);
            } catch (\Throwable $e) {
                $mimeType = 'application/octet-stream';
            }
        }

        return [$size, $mimeType];
    }

    /**
     * Generate course description using AI
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Services\GeminiService $geminiService
     * @return \Illuminate\Http\JsonResponse
     */
    public function generateDescription(Request $request, \App\Services\GeminiService $geminiService)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:120',
            'subcategory' => 'nullable|string|max:120',
            'language' => 'nullable|string|max:120',
            'difficulty' => 'nullable|string|max:40',
            'topics' => 'nullable|array',
            'existing_notes' => 'nullable|string|max:3000',
        ]);

        try {
            $result = $geminiService->generateCourseDescription($validated['title'], [
                'category' => $validated['category'] ?? null,
                'subcategory' => $validated['subcategory'] ?? null,
                'language' => $validated['language'] ?? null,
                'difficulty' => $validated['difficulty'] ?? null,
                'topics' => $validated['topics'] ?? [],
                'existing_notes' => $validated['existing_notes'] ?? null,
            ]);

            if (! ($result['ok'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => $result['error'] ?? 'Failed to generate course description.',
                ], (int) ($result['status'] ?? 502));
            }

            return response()->json([
                'success' => true,
                'source' => $result['source'] ?? WolinetAiService::PROVIDER_WOLINET,
                'description' => $result['description'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate description: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Stage 1 Auto-Prompt Suggestion Engine: returns 3 clickable prompt pills for a course title & live context.
     */
    public function suggestCoursePrompts(Request $request, GeminiService $geminiService): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:120',
            'subcategory' => 'nullable|string|max:120',
            'language' => 'nullable|string|max:120',
            'difficulty' => 'nullable|string|max:40',
        ]);

        $result = $geminiService->suggestCoursePrompts($validated['title'], [
            'category' => $validated['category'] ?? '',
            'subcategory' => $validated['subcategory'] ?? '',
            'language' => $validated['language'] ?? '',
            'difficulty' => $validated['difficulty'] ?? 'intermediate',
        ]);

        if (! ($result['ok'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['error'] ?? 'Unable to generate prompt suggestions.',
            ], (int) ($result['status'] ?? 502));
        }

        return response()->json([
            'success' => true,
            'source' => $result['source'],
            'suggestions' => $result['suggestions'],
        ]);
    }

    /**
     * Rich Text Editor Media Upload: stores uploaded images/audio/files in Sovereign Vault & returns URL.
     */
    public function uploadEditorMedia(Request $request, RustFsMediaService $rustFs): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,gif,webp,mp3,wav,ogg,m4a,pdf,txt,md,csv,docx,pptx,zip|max:25600',
        ]);

        $file = $request->file('file');
        $stored = $rustFs->storePrivateFile($file, 'courses/editor-media');
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $url = url('/api/video/stream?disk=' . urlencode($stored['disk']) . '&path=' . urlencode(ltrim($stored['path'], '/')));

        return response()->json([
            'success' => true,
            'url' => $url,
            'disk' => $stored['disk'],
            'path' => $stored['path'],
            'mime_type' => $mime,
            'original_name' => $file->getClientOriginalName(),
        ]);
    }

    /**
     * Immediate (single or chunked) Lesson Video Upload: stores straight into Sovereign Media Vault & queues HLS.
     */
    public function uploadLessonVideo(Request $request, RustFsMediaService $rustFs): JsonResponse
    {
        @set_time_limit(600);

        $request->validate([
            'video' => 'nullable|file|mimes:mp4,avi,mov,webm,mkv|max:524288',
            'chunk' => 'nullable|file|max:20480',
            'upload_id' => 'nullable|string|max:80',
            'chunk_index' => 'nullable|integer|min:0',
            'total_chunks' => 'nullable|integer|min:1|max:200',
            'file_name' => 'nullable|string|max:255',
            'lesson_id' => 'nullable|integer',
            'course_id' => 'nullable|integer',
            'target' => 'nullable|string|in:lesson,intro',
        ]);

        $uploadedFile = null;
        $cleanupTempPath = null;
        $originalName = trim((string) $request->input('file_name', 'lecture.mp4'));

        if ($request->hasFile('video')) {
            $uploadedFile = $request->file('video');
            $originalName = $uploadedFile->getClientOriginalName();
        } elseif ($request->hasFile('chunk')) {
            $uploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('upload_id', ''));
            $chunkIndex = (int) $request->input('chunk_index', 0);
            $totalChunks = (int) $request->input('total_chunks', 1);

            if ($uploadId === '') {
                return response()->json(['success' => false, 'message' => 'Missing upload_id for chunked upload.'], 422);
            }

            $chunkDir = storage_path('app/tmp/video-chunks/' . $uploadId);
            if (! is_dir($chunkDir)) {
                @mkdir($chunkDir, 0755, true);
            }

            $chunkFile = $request->file('chunk');
            $partPath = $chunkDir . '/part_' . str_pad((string) $chunkIndex, 5, '0', STR_PAD_LEFT);
            $chunkFile->move($chunkDir, basename($partPath));

            if ($chunkIndex + 1 < $totalChunks) {
                return response()->json([
                    'success' => true,
                    'completed' => false,
                    'chunk_index' => $chunkIndex,
                    'total_chunks' => $totalChunks,
                ]);
            }

            $ext = pathinfo($originalName, PATHINFO_EXTENSION) ?: 'mp4';
            if (! preg_match('/^(mp4|avi|mov|webm|mkv)$/i', $ext)) {
                $ext = 'mp4';
            }
            $assembledPath = $chunkDir . '/assembled.' . strtolower($ext);
            $out = fopen($assembledPath, 'wb');
            if ($out === false) {
                return response()->json(['success' => false, 'message' => 'Failed to assemble uploaded video chunks.'], 500);
            }

            for ($i = 0; $i < $totalChunks; $i++) {
                $p = $chunkDir . '/part_' . str_pad((string) $i, 5, '0', STR_PAD_LEFT);
                if (! is_file($p)) {
                    fclose($out);
                    return response()->json(['success' => false, 'message' => "Missing video chunk #{$i}."], 422);
                }
                $in = fopen($p, 'rb');
                if ($in !== false) {
                    stream_copy_to_stream($in, $out);
                    fclose($in);
                }
                @unlink($p);
            }
            fclose($out);

            $cleanupTempPath = $chunkDir;
            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $assembledPath,
                basename($originalName) ?: ('lecture.' . strtolower($ext)),
                null,
                null,
                true
            );
        } else {
            return response()->json(['success' => false, 'message' => 'No video file or chunk received.'], 422);
        }

        try {
            $uploadTarget = (string) $request->input('target', 'lesson');

            if ($uploadTarget === 'intro') {
                $stored = $this->fileUploadService->uploadSovereignIntroVideo($uploadedFile);
                $courseId = (int) $request->input('course_id', 0);
                if ($courseId > 0) {
                    $course = Course::find($courseId);
                    $user = Auth::user();
                    $canManage = $course && $user && (
                        in_array($user->role, ['admin', 'super-admin'], true)
                        || $course->canUserManageCurriculum($user)
                    );
                    if ($canManage) {
                        if ($course->intro_video && ! str_starts_with($course->intro_video, 'http') && $course->intro_video !== $stored['path']) {
                            $rustFs->deleteLessonMedia($course->intro_video_disk ?: 'public', $course->intro_video);
                        }
                        $course->update([
                            'intro_video' => $stored['path'],
                            'intro_video_disk' => $stored['disk'],
                        ]);
                    }
                }

                return response()->json([
                    'success' => true,
                    'completed' => true,
                    'target' => 'intro',
                    'path' => $stored['path'],
                    'disk' => $stored['disk'],
                    'file_name' => $originalName,
                    'url' => url('/api/video/stream?disk=' . urlencode($stored['disk']) . '&path=' . urlencode(ltrim($stored['path'], '/'))),
                ]);
            }

            $stored = $this->fileUploadService->uploadSovereignLessonVideo($uploadedFile);
            $hlsStatus = 'pending';

            $lessonId = (int) $request->input('lesson_id', 0);
            if ($lessonId > 0) {
                $lesson = Lesson::with('topic.course')->find($lessonId);
                $user = Auth::user();
                $course = $lesson?->topic?->course;
                $canManage = $lesson && $user && (
                    in_array($user->role, ['admin', 'super-admin'], true)
                    || ($course && $course->canUserManageCurriculum($user))
                );

                if ($canManage) {
                    if ($lesson->video_path) {
                        $rustFs->deleteLessonMedia($lesson->storage_disk, $lesson->video_path, $lesson->id);
                    }
                    $lesson->update([
                        'video_type' => 'rustfs',
                        'video_path' => $stored['path'],
                        'storage_disk' => $stored['disk'],
                        'hls_status' => 'pending',
                        'hls_manifest_path' => null,
                        'hls_renditions' => null,
                        'hls_transcoded_at' => null,
                        'hls_error' => null,
                    ]);
                    try {
                        \App\Jobs\TranscodeLessonVideoToHlsJob::dispatch($lesson->id);
                    } catch (\Throwable $e) {
                        Log::warning('HLS transcode dispatch failed on direct lesson upload', [
                            'lesson_id' => $lesson->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            return response()->json([
                'success' => true,
                'completed' => true,
                'path' => $stored['path'],
                'disk' => $stored['disk'],
                'hls_status' => $hlsStatus,
                'file_name' => $originalName,
                'url' => url('/api/video/stream?disk=' . urlencode($stored['disk']) . '&path=' . urlencode(ltrim($stored['path'], '/'))),
            ]);
        } finally {
            if ($cleanupTempPath && is_dir($cleanupTempPath)) {
                @array_map('unlink', glob($cleanupTempPath . '/*') ?: []);
                @rmdir($cleanupTempPath);
            }
        }
    }

    /**
     * AI Course Builder: one prompt (plus optional document & URL) drafts full course + curriculum.
     */
    public function aiCourseBuilder(Request $request, GeminiService $geminiService, GenerateFullCourseAction $fullCourseAction): JsonResponse
    {
        @set_time_limit(180);

        $request->validate([
            'prompt' => 'required|string|max:2000',
            'document' => 'nullable|file|mimes:txt,md,csv,html,json,pdf|max:5120',
            'reference_url' => 'nullable|url|max:1000',
            'title' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:120',
            'subcategory' => 'nullable|string|max:120',
            'language' => 'nullable|string|max:120',
            'difficulty' => 'nullable|string|max:40',
        ]);

        $ctx = $fullCourseAction->extractContext($request->file('document'), $request->input('reference_url'));
        $result = $geminiService->draftFullCourse($request->input('prompt'), $ctx['document_text'], [
            'reference_excerpt' => $ctx['reference_excerpt'],
            'title' => $request->input('title'),
            'category' => $request->input('category'),
            'subcategory' => $request->input('subcategory'),
            'language' => $request->input('language'),
            'difficulty' => $request->input('difficulty'),
        ]);

        if (! ($result['ok'] ?? false) || empty($result['data'])) {
            return response()->json([
                'success' => false,
                'message' => $result['error'] ?? 'Wolinet AI could not draft this course.',
            ], (int) ($result['status'] ?? 502));
        }

        return response()->json([
            'success' => true,
            'source' => $result['source'],
            'draft' => $result['data'],
        ]);
    }

    /**
     * One-click AI Full Course Creator: drafts and persists Course, Topics, Lessons, Quizzes, Assignments, and FAQs.
     */
    public function aiCourseCreate(Request $request, GenerateFullCourseAction $fullCourseAction): JsonResponse
    {
        @set_time_limit(180);

        $user = Auth::user();
        if (! $user || ($user->role !== 'admin' && ! $user->is_approved)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to create courses.'], 403);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'prompt' => 'nullable|string|max:2000',
            'draft_json' => 'nullable|string|max:200000',
            'document' => 'nullable|file|mimes:txt,md,csv,html,json,pdf|max:5120',
            'reference_url' => 'nullable|url|max:1000',
            'status' => 'nullable|in:draft,pending,published',
            'delivery_mode' => 'nullable|in:online,face_to_face,hybrid',
            'pricing_model' => 'nullable|in:free,paid',
            'regular_price' => 'nullable|numeric|min:0',
            'course_category_id' => 'nullable|exists:course_categories,id',
            'course_subcategory_id' => 'nullable|exists:course_categories,id',
            'course_language_id' => 'nullable|exists:course_languages,id',
            'language' => 'nullable|string|max:120',
            'category' => 'nullable|string|max:120',
            'subcategory' => 'nullable|string|max:120',
            'difficulty' => 'nullable|string|max:40',
            'generate_cover' => 'nullable|boolean',
        ]);

        if (empty($validated['draft_json']) && trim((string) ($validated['prompt'] ?? '')) === '' && trim((string) ($validated['title'] ?? '')) === '') {
            return response()->json(['success' => false, 'message' => 'Please enter a course title or describe the course you want AI to build.'], 422);
        }

        try {
            $result = $fullCourseAction->execute($user, $validated, $request->file('document'));
        } catch (\RuntimeException $e) {
            $status = in_array($e->getCode(), [422, 502, 503], true) ? $e->getCode() : 502;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);
        }

        $course = $result['course'];
        $isAdmin = $user->role === 'admin';

        return response()->json([
            'success' => true,
            'source' => $result['source'],
            'course_id' => $course->id,
            'title' => $course->title,
            'stats' => $result['stats'],
            'edit_url' => $isAdmin
                ? route('admin.courses.edit', $course->id)
                : route('instructor.courses.edit', $course->id),
        ], 201);
    }

    /**
     * Generate and save a clean AI course thumbnail onto public storage when enabled.
     */
    private function tryGenerateCourseCover(WolinetAiService $wolinetAi, string $courseTitle): ?string
    {
        try {
            $result = $wolinetAi->generateImage(
                "Clean, modern university course thumbnail illustration for {$courseTitle}. No text overlays, academic minimal editorial style.",
                ['size' => '1024x1024', 'model' => 'Wolinet Image Pro']
            );

            $first = $result['data']['data'][0] ?? null;
            if (! is_array($first)) {
                return null;
            }

            $bytes = null;
            if (! empty($first['b64_json'])) {
                $bytes = base64_decode((string) $first['b64_json'], true) ?: null;
            } elseif (! empty($first['url'])) {
                $imgResp = \Illuminate\Support\Facades\Http::timeout(20)->get((string) $first['url']);
                if ($imgResp->successful()) {
                    $bytes = $imgResp->body();
                }
            }

            if ($bytes === null || $bytes === '') {
                return null;
            }

            $path = 'courses/ai-covers/course-' . uniqid() . '.png';
            Storage::disk('public')->put($path, $bytes);

            return $path;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * AI Studio: outline, lesson_text, quiz_questions, assignment_rubric, faqs, marketing_copy.
     */
    public function aiStudio(Request $request, GeminiService $geminiService): JsonResponse
    {
        $request->validate([
            'mode' => 'required|in:outline,lesson_text,quiz_questions,assignment_rubric,faqs,marketing_copy,additional_bundle',
            'prompt' => 'required|string|max:2000',
            'course_title' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:120',
            'language' => 'nullable|string|max:120',
            'difficulty' => 'nullable|string|max:40',
            'document' => 'nullable|file|mimes:txt,md,csv,html,json,pdf|max:5120',
        ]);

        $docText = null;
        if ($request->hasFile('document')) {
            $docText = @file_get_contents($request->file('document')->getRealPath()) ?: null;
        }

        $result = $geminiService->generateStudioContent($request->input('mode'), $request->input('prompt'), [
            'course_title' => $request->input('course_title'),
            'category' => $request->input('category'),
            'language' => $request->input('language'),
            'difficulty' => $request->input('difficulty'),
            'document_text' => $docText,
        ]);

        if (! ($result['ok'] ?? false) || empty($result['data'])) {
            return response()->json([
                'success' => false,
                'mode' => $request->input('mode'),
                'message' => $result['error'] ?? 'Wolinet AI Studio could not generate content.',
            ], (int) ($result['status'] ?? 502));
        }

        return response()->json([
            'success' => true,
            'mode' => $request->input('mode'),
            'source' => $result['source'],
            'data' => $result['data'],
        ]);
    }

    /**
     * Persist kept & newly uploaded study attachments on a Lesson inside the private media vault.
     */
    private function syncLessonAttachments(Request $request, Lesson $lesson, int $topicIndex, int $lessonIndex, array $lessonData): void
    {
        $keptIds = [];
        foreach ((array) ($lessonData['existing_attachments'] ?? []) as $existing) {
            if (! empty($existing['id'])) {
                $keptIds[] = (int) $existing['id'];
            }
        }

        $removed = $lesson->attachments()->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))->get();
        $vault = app(RustFsMediaService::class);
        foreach ($removed as $att) {
            $vault->deleteLessonMedia($att->storage_disk, $att->file_path);
            $att->delete();
        }

        $uploadedFiles = [];
        $allFiles = $request->allFiles();
        $idx = 0;
        while (true) {
            $key = "lesson_attachment_{$topicIndex}_{$lessonIndex}_{$idx}";
            if (isset($allFiles[$key]) && $allFiles[$key] instanceof \Illuminate\Http\UploadedFile) {
                $uploadedFiles[] = $allFiles[$key];
                $idx++;
            } else {
                break;
            }
        }

        if ($uploadedFiles === [] && isset($allFiles['topics'][$topicIndex]['lessons'][$lessonIndex]['attachments'])) {
            $nested = $allFiles['topics'][$topicIndex]['lessons'][$lessonIndex]['attachments'];
            $uploadedFiles = is_array($nested) ? $nested : [$nested];
        }

        $orderBase = (int) $lesson->attachments()->max('order') + 1;
        foreach ($uploadedFiles as $offset => $file) {
            if (! ($file instanceof \Illuminate\Http\UploadedFile)) {
                continue;
            }
            $stored = $vault->storePrivateFile($file, 'courses/attachments/lesson-' . $lesson->id);
            LessonAttachment::create([
                'lesson_id' => $lesson->id,
                'title' => pathinfo($stored['original_filename'], PATHINFO_FILENAME) ?: $stored['original_filename'],
                'file_path' => $stored['path'],
                'original_filename' => $stored['original_filename'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['file_size'],
                'storage_disk' => $stored['disk'],
                'downloadable' => true,
                'order' => $orderBase + $offset,
            ]);
        }
    }

    /**
     * One-link YouTube playlist import into lesson drafts.
     */
    public function importYoutubePlaylist(Request $request, YouTubePlaylistService $ytService): JsonResponse
    {
        $request->validate([
            'playlist_url' => 'required|string|max:500',
        ]);

        $result = $ytService->fetchPlaylistVideos($request->input('playlist_url'));

        return response()->json([
            'success' => empty($result['error']),
            'playlist_id' => $result['playlist_id'],
            'title' => $result['title'],
            'videos' => $result['videos'],
            'message' => $result['error'] ?? ('Imported ' . count($result['videos']) . ' videos.'),
        ], empty($result['error']) ? 200 : 422);
    }

    /**
     * Generate AI course cover art via Wolinet Lango/Wolinex (`POST /v1/images/generations`).
     */
    public function aiImage(Request $request, WolinetAiService $wolinetAi): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => 'required|string|max:1200',
            'size' => 'nullable|string|max:32',
            'model' => 'nullable|string|max:120',
        ]);

        $result = $wolinetAi->generateImage($validated['prompt'], [
            'size' => $validated['size'] ?? '1024x1024',
            'model' => $validated['model'] ?? 'Wolinet Image Pro',
        ]);

        return response()->json([
            'success' => (bool) ($result['ok'] ?? false),
            'provider' => $result['provider'] ?? $wolinetAi->activeProvider(),
            'data' => $result['data'] ?? null,
            'message' => $result['error'] ?? 'Image generated.',
        ], ($result['ok'] ?? false) ? 200 : 422);
    }

    /**
     * Extract syllabus text from a remote document/image URL via Lango OCR (`POST /v1/ocr`).
     */
    public function aiOcr(Request $request, WolinetAiService $wolinetAi): JsonResponse
    {
        $validated = $request->validate([
            'document_url' => 'required|string|max:1000',
            'model' => 'nullable|string|max:120',
        ]);

        $result = $wolinetAi->runOcr($validated['document_url'], [
            'model' => $validated['model'] ?? 'Wolinet Pro Free',
        ]);

        return response()->json([
            'success' => (bool) ($result['ok'] ?? false),
            'provider' => $result['provider'] ?? WolinetAiService::PROVIDER_WOLINET,
            'data' => $result['data'] ?? null,
            'message' => $result['error'] ?? 'OCR extraction complete.',
        ], ($result['ok'] ?? false) ? 200 : 422);
    }

    /**
     * Search academic sources (`POST /v1/browser/search`) and optional Wolinex RAG collection.
     */
    public function aiResearch(Request $request, WolinetAiService $wolinetAi): JsonResponse
    {
        $validated = $request->validate([
            'query' => 'required|string|max:500',
            'knowledge_id' => 'nullable|string|max:160',
            'max_results' => 'nullable|integer|min:1|max:10',
        ]);

        $web = $wolinetAi->browserSearch($validated['query'], (int) ($validated['max_results'] ?? 5));
        $rag = null;
        if (! empty($validated['knowledge_id'])) {
            $rag = $wolinetAi->queryKnowledge($validated['knowledge_id'], $validated['query'], 4);
        }

        $ok = (bool) (($web['ok'] ?? false) || ($rag['ok'] ?? false));

        return response()->json([
            'success' => $ok,
            'web' => $web['data'] ?? null,
            'rag' => $rag['contexts'] ?? [],
            'message' => $ok ? 'Research complete.' : ($web['error'] ?? $rag['error'] ?? 'Research unavailable.'),
        ], $ok ? 200 : 422);
    }

    /**
     * Transcribe uploaded lecture audio (`POST /v1/audio/transcriptions`).
     */
    public function aiTranscribe(Request $request, WolinetAiService $wolinetAi): JsonResponse
    {
        $request->validate([
            'audio' => 'required|file|mimes:mp3,wav,m4a,ogg,webm,mp4|max:25600',
        ]);

        $file = $request->file('audio');
        $result = $wolinetAi->transcribeAudio($file->getRealPath());

        return response()->json([
            'success' => (bool) ($result['ok'] ?? false),
            'text' => $result['text'] ?? '',
            'data' => $result['data'] ?? null,
            'message' => $result['error'] ?? 'Transcription complete.',
        ], ($result['ok'] ?? false) ? 200 : 422);
    }

    /**
     * Sync co-instructors for a course (only approved instructors; primary keeps remaining %).
     */
    private function syncCoInstructors(Course $course, mixed $rows): void
    {
        if (!is_array($rows)) {
            return;
        }

        $course->coInstructors()->delete();
        $totalShare = 0.0;

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            if ($email === '') {
                continue;
            }
            $coUser = User::where('email', $email)
                ->where('role', 'instructor')
                ->where('is_approved', true)
                ->first();

            if (!$coUser || $coUser->id === (int) $course->instructor_id) {
                continue;
            }

            $share = max(0.0, min(100.0, (float) ($row['revenue_share'] ?? $row['revenue_share_percent'] ?? 0)));
            if ($totalShare + $share > 100.0) {
                $share = max(0.0, 100.0 - $totalShare);
            }
            $totalShare += $share;

            CourseCoInstructor::updateOrCreate(
                ['course_id' => $course->id, 'user_id' => $coUser->id],
                [
                    'revenue_share' => $share,
                    'can_edit' => filter_var($row['can_edit'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ]
            );
        }
    }

    /**
     * Sync Course FAQs.
     */
    private function syncFaqs(Course $course, mixed $rows): void
    {
        if (!is_array($rows)) {
            return;
        }
        $course->faqs()->delete();
        foreach (array_values($rows) as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $q = trim((string) ($row['question'] ?? ''));
            $a = trim((string) ($row['answer'] ?? ''));
            if ($q === '' || $a === '') {
                continue;
            }
            CourseFaq::create([
                'course_id' => $course->id,
                'question' => $q,
                'answer' => $a,
                'order' => $idx,
            ]);
        }
    }

    /**
     * Upsert quiz questions cleanly (preserving explanation, marks, and text answer across updates).
     */
    private function upsertQuizQuestions(Quiz $quiz, mixed $questions, array &$requestQuestionIds, bool $pruneMissing): void
    {
        $existingIds = $pruneMissing ? $quiz->questions()->pluck('id')->toArray() : [];
        $keptIds = [];

        if (is_array($questions)) {
            foreach ($questions as $questionIndex => $questionData) {
                if (! is_array($questionData)) {
                    continue;
                }
                $questionId = $questionData['id'] ?? null;
                $questionType = (string) ($questionData['type'] ?? 'multiple-choice');
                $options = $this->normalizeQuestionOptions($questionData['options'] ?? [], $questionType);
                $payload = [
                    'quiz_id' => $quiz->id,
                    'question' => $questionData['question'] ?? '',
                    'type' => $questionType,
                    'options' => $options,
                    'correct_answer' => (int) ($questionData['correct_answer'] ?? 0),
                    'correct_answer_text' => $questionData['correct_answer_text'] ?? null,
                    'explanation' => $questionData['explanation'] ?? null,
                    'marks' => max(1, (int) ($questionData['marks'] ?? 1)),
                    'order' => $questionIndex,
                ];

                if ($pruneMissing && $questionId && ($question = QuizQuestion::where('id', $questionId)->where('quiz_id', $quiz->id)->first())) {
                    $question->update($payload);
                } else {
                    $question = QuizQuestion::create($payload);
                }

                $keptIds[] = $question->id;
                $requestQuestionIds[] = $question->id;
            }
        }

        if ($pruneMissing) {
            $toDelete = array_diff($existingIds, $keptIds);
            if (! empty($toDelete)) {
                QuizQuestion::whereIn('id', $toDelete)->delete();
            }
        }
    }

    /**
     * Normalize quiz question options across multiple-choice, true-false, and matching pairs.
     */
    private function normalizeQuestionOptions(mixed $rawOptions, string $type): array
    {
        $options = $this->decodeJsonField($rawOptions) ?? (is_array($rawOptions) ? $rawOptions : []);

        if ($type !== 'matching') {
            return array_values($options);
        }

        $normalized = [];
        foreach ($options as $entry) {
            if (is_string($entry)) {
                $decoded = json_decode($entry, true);
                if (is_array($decoded)) {
                    $entry = $decoded;
                }
            }
            if (is_array($entry)) {
                $normalized[] = [
                    'prompt' => (string) ($entry['prompt'] ?? ''),
                    'match' => (string) ($entry['match'] ?? ''),
                ];
            }
        }

        return $normalized;
    }

    /**
     * Normalize JSON-encoded or array fields safely.
     */
    private function decodeJsonField(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }
}
