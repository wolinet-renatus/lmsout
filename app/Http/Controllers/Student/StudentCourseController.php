<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitAssignmentRequest;
use App\Http\Requests\SubmitQuizRequest;
use App\Jobs\EvaluateCertificateClearanceJob;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Payment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizQuestion;
use App\Models\CourseTopic;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\RustFsMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

/**
 * Student Course Controller
 *
 * This controller handles the student course functionality.
 *
 * @package App\Http\Controllers\Student
 * @author Renatus Bernardo
 */
class StudentCourseController extends Controller
{
    protected $fileUploadService;

    /**
     * Initialize dependencies for this class.
     */
    public function __construct(FileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Display the specified resource details.
     */
    public function show(Request $request, $courseId)
    {
        $user = $this->currentUser();

        $course = Course::with([
            'topics.lessons.liveClass',
            'topics.lessons.attachments',
            'topics.quizzes.questions',
            'topics.quizzes.questionBank.items',
            'topics.assignments.files',
            'instructor'
        ])->findOrFail($courseId);

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->first();

        if (! $enrollment) {
            if ($course->requiresApplicantForm()) {
                return redirect()->route('courses.apply', $course->id);
            }

            $isCourseFree = $course->pricing_model === 'free' || (float) ($course->sale_price > 0 ? $course->sale_price : $course->regular_price) <= 0;
            $starterTopic = $course->topics->sortBy('order')->first(fn ($t) => $t->is_free || (float) $t->price <= 0);

            if ($isCourseFree) {
                $enrollment = Enrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'course_topic_id' => null,
                    'status' => Enrollment::STATUS_APPROVED,
                    'enrolled_at' => now(),
                ]);
                \App\Jobs\EnrolLearnerInEngineJob::dispatch($user->id, $course->id);
            } elseif ($starterTopic) {
                $enrollment = Enrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'course_topic_id' => $starterTopic->id,
                    'status' => Enrollment::STATUS_APPROVED,
                    'enrolled_at' => now(),
                ]);
                \App\Jobs\EnrolLearnerInEngineJob::dispatch($user->id, $course->id);
            } else {
                // Virtual preview/modular shell so learner can inspect modules & unlock individual topics cleanly
                $enrollment = new Enrollment([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'course_topic_id' => 0,
                    'status' => Enrollment::STATUS_APPROVED,
                    'enrolled_at' => now(),
                ]);
                $enrollment->id = 0;
            }
        }

        $isCompleted = $enrollment->status === Enrollment::STATUS_COMPLETED || $this->isCourseCompleted($user, $enrollment, $course);
        if ($isCompleted && $enrollment->status !== Enrollment::STATUS_COMPLETED) {
            $enrollment->update(['status' => Enrollment::STATUS_COMPLETED]);
            $enrollment->refresh();
        }

        $userProgress = $user->lessonProgress()
            ->where('enrollment_id', $enrollment->id)
            ->get()
            ->keyBy('lesson_id');

        $userQuizAttempts = $user->quizAttempts()
            ->where('enrollment_id', $enrollment->id)
            ->orderBy('passed', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->keyBy('quiz_id');

        $userAssignmentSubmissions = $user->assignmentSubmissions()
            ->where('enrollment_id', $enrollment->id)
            ->get()
            ->keyBy('assignment_id');

        $accessibleItems = [];
        $allItems = $this->getAllCourseItems($course);
        $paidInFull = $this->isCoursePaidInFull($user, $enrollment, $course);
        foreach ($allItems as $item) {
            $accessibleItems[$item['type'] . '_' . $item['id']] = $this->isItemAccessible($user, $enrollment, $courseId, $item['type'], $item['id'], $course, $paidInFull);
        }

        // Resolve requested item (?item_type=...&item_id=...) if accessible, else resume at first incomplete accessible item.
        $currentItem = null;
        $currentItemType = 'lesson';

        $requestedType = $request->query('item_type');
        $requestedId = $request->integer('item_id');
        if ($requestedType && $requestedId && ($accessibleItems[$requestedType . '_' . $requestedId] ?? false)) {
            $currentItem = $this->findCourseItemModel($course, $requestedType, $requestedId);
            if ($currentItem) {
                $currentItemType = $requestedType;
            }
        }

        if (! $currentItem) {
            foreach ($allItems as $item) {
                $isItemAccessible = $accessibleItems[$item['type'] . '_' . $item['id']] ?? false;
                $isDone = $this->isItemCompletedFromCollections($item['type'], $item['id'], $userProgress, $userQuizAttempts, $userAssignmentSubmissions);
                if ($isItemAccessible && ! $isDone) {
                    $currentItem = $this->findCourseItemModel($course, $item['type'], $item['id']);
                    if ($currentItem) {
                        $currentItemType = $item['type'];
                        break;
                    }
                }
            }
        }

        if (! $currentItem && $allItems->isNotEmpty()) {
            $fallbackItem = $allItems->first();
            $currentItem = $this->findCourseItemModel($course, $fallbackItem['type'], $fallbackItem['id']);
            $currentItemType = $fallbackItem['type'];
        }

        // Ensure an initial LessonProgress row exists when opening on a lesson so immediate Mark Complete succeeds.
        if ($currentItemType === 'lesson' && $currentItem instanceof Lesson) {
            $initialProgress = LessonProgress::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'lesson_id' => $currentItem->id,
                    'enrollment_id' => $enrollment->id,
                ],
                [
                    'is_completed' => false,
                    'progress_percentage' => 0,
                    'last_accessed_at' => now(),
                ]
            );
            $userProgress[$currentItem->id] = $initialProgress;
        }

        $topicsData = [];
        foreach ($course->topics as $index => $topic) {
            $progressStats = $topic->getProgressStats($userProgress, $userQuizAttempts, $userAssignmentSubmissions);
            $isTopicPaid = ! $topic->is_free && (float) $topic->price > 0;
            $hasTopicAccess = $this->userHasTopicAccess($user, $course, $topic, $enrollment);
            $topicDripLock = $this->checkDripGate($topic, null, $enrollment);
            $topicCheckoutUrl = route('courses.checkout', ['id' => $course->id, 'topic_id' => $topic->id]);

            $itemsData = [];

            foreach ($topic->lessons as $lesson) {
                $progress = $userProgress[$lesson->id] ?? null;
                $isAccessible = $accessibleItems['lesson_' . $lesson->id] ?? false;
                $isFreePreview = (bool) ($lesson->is_preview || ($isTopicPaid && $lesson->is_free));
                $lessonDripLock = $this->checkDripGate($topic, $lesson, $enrollment);
                $lockReason = null;
                if (! $isAccessible) {
                    if ($isTopicPaid && ! $hasTopicAccess && ! $isFreePreview) {
                        $lockReason = 'paid_topic';
                    } elseif ($lessonDripLock !== null) {
                        $lockReason = 'drip';
                    } else {
                        $lockReason = 'sequence';
                    }
                }
                $itemsData[] = [
                    'id' => $lesson->id,
                    'type' => 'lesson',
                    'order' => $lesson->order ?? 0,
                    'title' => $lesson->title,
                    'duration_formatted' => $lesson->formatted_duration,
                    'is_completed' => $progress && $progress->is_completed,
                    'is_active' => $currentItemType === 'lesson' && $currentItem && $currentItem->id == $lesson->id,
                    'is_accessible' => $isAccessible,
                    'is_free_preview' => $isFreePreview,
                    'lock_reason' => $lockReason,
                    'checkout_url' => $topicCheckoutUrl,
                    'is_live' => (bool) $lesson->is_live,
                    'live_status' => $lesson->liveClass?->status,
                ];
            }

            foreach ($topic->quizzes as $quiz) {
                $attempt = $userQuizAttempts[$quiz->id] ?? null;
                $isAccessible = $accessibleItems['quiz_' . $quiz->id] ?? false;
                $lockReason = ! $isAccessible
                    ? (($isTopicPaid && ! $hasTopicAccess) ? 'paid_topic' : ($topicDripLock !== null ? 'drip' : 'sequence'))
                    : null;
                $itemsData[] = [
                    'id' => $quiz->id,
                    'type' => 'quiz',
                    'order' => $quiz->order ?? 0,
                    'title' => $quiz->title,
                    'duration_formatted' => '',
                    'is_completed' => $attempt && $attempt->passed,
                    'is_active' => $currentItemType === 'quiz' && $currentItem && $currentItem->id == $quiz->id,
                    'is_accessible' => $isAccessible,
                    'is_free_preview' => false,
                    'lock_reason' => $lockReason,
                    'checkout_url' => $topicCheckoutUrl,
                ];
            }

            foreach ($topic->assignments as $assignment) {
                $submission = $userAssignmentSubmissions[$assignment->id] ?? null;
                $isAccessible = $accessibleItems['assignment_' . $assignment->id] ?? false;
                $lockReason = ! $isAccessible
                    ? (($isTopicPaid && ! $hasTopicAccess) ? 'paid_topic' : ($topicDripLock !== null ? 'drip' : 'sequence'))
                    : null;
                $itemsData[] = [
                    'id' => $assignment->id,
                    'type' => 'assignment',
                    'order' => $assignment->order ?? 0,
                    'title' => $assignment->title,
                    'duration_formatted' => '',
                    'is_completed' => $submission !== null,
                    'is_active' => $currentItemType === 'assignment' && $currentItem && $currentItem->id == $assignment->id,
                    'is_accessible' => $isAccessible,
                    'is_free_preview' => false,
                    'lock_reason' => $lockReason,
                    'checkout_url' => $topicCheckoutUrl,
                ];
            }

            usort($itemsData, fn ($a, $b) => ($a['order'] <=> $b['order']));

            $topicsData[] = [
                'topic' => $topic,
                'index' => $index,
                'progress' => $progressStats,
                'items' => $itemsData,
                'is_free' => ! $isTopicPaid,
                'is_paid' => $isTopicPaid,
                'price' => (float) ($topic->price ?? 0),
                'has_access' => $hasTopicAccess,
                'is_drip_locked' => $topicDripLock !== null,
                'drip_unlock_at' => $topicDripLock['unlock_at'] ?? null,
                'checkout_url' => $topicCheckoutUrl,
            ];
        }

        $currentItemDurationFormatted = '';
        $initialLessonVideoData = null;
        $initialQuizPassed = false;
        $initialQuizResultsData = null;
        $initialQuizActiveAttempt = null;
        $initialQuizSavedAnswers = collect();
        $initialAssignmentSubmissionData = null;

        if ($currentItemType === 'lesson' && $currentItem instanceof Lesson) {
            $currentItemDurationFormatted = $currentItem->formatted_duration;
            $initialLessonVideoData = $this->prepareLessonVideoData($currentItem);
        } elseif ($currentItemType === 'quiz' && $currentItem instanceof Quiz) {
            $this->materializeQuestionBankIfNeeded($currentItem);
            $quizAttempt = $userQuizAttempts[$currentItem->id] ?? null;
            if ($quizAttempt && $quizAttempt->passed) {
                $initialQuizPassed = true;
                $initialQuizResultsData = $this->prepareQuizResultsData($quizAttempt->load('answers.question'), $currentItem);
            } else {
                $initialQuizActiveAttempt = QuizAttempt::with('answers')
                    ->where('user_id', $user->id)
                    ->where('quiz_id', $currentItem->id)
                    ->where('enrollment_id', $enrollment->id)
                    ->where('status', 'in_progress')
                    ->latest('id')
                    ->first();
                $initialQuizSavedAnswers = $initialQuizActiveAttempt
                    ? $initialQuizActiveAttempt->answers->keyBy('question_id')
                    : collect();
                if ($currentItem->shuffle_questions) {
                    $currentItem->setRelation('questions', $currentItem->questions->shuffle()->values());
                }
            }
        } elseif ($currentItemType === 'assignment' && $currentItem instanceof Assignment) {
            $initialSubmission = $userAssignmentSubmissions[$currentItem->id] ?? null;
            if ($initialSubmission) {
                $initialAssignmentSubmissionData = $this->formatAssignmentSubmissionData($initialSubmission);
            }
        }

        $progressSummary = $this->buildProgressSummary($allItems, $userProgress, $userQuizAttempts, $userAssignmentSubmissions);
        $gradebook = $this->buildCourseGradebook($course, $enrollment, $isCompleted, $userProgress, $userQuizAttempts, $userAssignmentSubmissions);
        $navigation = $currentItem
            ? $this->buildNavigationState($user, $enrollment, $courseId, $allItems, $currentItemType, $currentItem->id)
            : ['has_previous' => false, 'has_next' => false, 'next_accessible' => false, 'previous_item' => null, 'next_item' => null];

        return view('student.course-access', compact(
            'course',
            'enrollment',
            'currentItem',
            'currentItemType',
            'currentItemDurationFormatted',
            'userProgress',
            'userQuizAttempts',
            'userAssignmentSubmissions',
            'accessibleItems',
            'topicsData',
            'initialLessonVideoData',
            'initialQuizPassed',
            'initialQuizResultsData',
            'initialQuizActiveAttempt',
            'initialQuizSavedAnswers',
            'initialAssignmentSubmissionData',
            'isCompleted',
            'progressSummary',
            'gradebook',
            'navigation'
        ));
    }

    /**
     * Load lesson.
     */
    public function loadLesson(Request $request)
    {
        $user = $this->currentUser();
        $lessonId = $request->input('lesson_id');
        $courseId = $request->input('course_id') ?: $request->route('courseId');

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $lesson = Lesson::with(['topic.course', 'liveClass', 'attachments'])->findOrFail($lessonId);

        if ($lesson->topic->course_id != $courseId) {
            return response()->json(['error' => 'Lesson does not belong to this course'], 403);
        }

        $courseModel = $lesson->topic->course;
        $navigation = $this->buildNavigationState($user, $enrollment, $courseId, null, 'lesson', $lesson->id);

        // R6.3 & R6.4: Pay-per-topic access gate renders interactive locked-content checkout card smoothly
        if (! $lesson->is_free && ! $lesson->is_preview && ! $this->userHasTopicAccess($user, $courseModel, $lesson->topic, $enrollment)) {
            $html = view('student.course-access.partials.locked-content', [
                'course' => $courseModel,
                'topic' => $lesson->topic,
                'lesson' => $lesson,
                'lockReason' => 'paid_topic',
                'unlockAt' => null,
            ])->render();

            return response()->json([
                'success' => true,
                'locked' => true,
                'lock_reason' => 'paid_topic',
                'html' => $html,
                'lesson_id' => $lesson->id,
                'type' => 'lesson',
                'title' => $lesson->title,
                'navigation' => $navigation,
            ]);
        }

        // R6.5: Drip schedule gate (drip_days / drip_date)
        $dripLock = $this->checkDripGate($lesson->topic, $lesson, $enrollment);
        if ($dripLock !== null) {
            $html = view('student.course-access.partials.locked-content', [
                'course' => $courseModel,
                'topic' => $lesson->topic,
                'lesson' => $lesson,
                'lockReason' => 'drip',
                'unlockAt' => $dripLock['unlock_at'],
            ])->render();

            return response()->json([
                'success' => true,
                'locked' => true,
                'lock_reason' => 'drip',
                'html' => $html,
                'lesson_id' => $lesson->id,
                'type' => 'lesson',
                'title' => $lesson->title,
                'navigation' => $navigation,
            ]);
        }

        if (!$this->isItemAccessible($user, $enrollment, $courseId, 'lesson', $lessonId)) {
            return response()->json([
                'success' => false,
                'error' => 'Please complete the previous lessons before accessing this one.',
                'locked' => true,
            ], 403);
        }

        $progress = LessonProgress::firstOrCreate(
            [
                'user_id' => $user->id,
                'lesson_id' => $lessonId,
                'enrollment_id' => $enrollment->id,
            ],
            [
                'is_completed' => false,
                'progress_percentage' => 0,
                'last_accessed_at' => now(),
            ]
        );

        $progress->update(['last_accessed_at' => now()]);

        $videoData = $this->prepareLessonVideoData($lesson);

        $html = view('student.course-access.partials.lesson-content', [
            'course' => $lesson->topic->course,
            'lesson' => $lesson,
            'progress' => $progress,
            'videoData' => $videoData,
        ])->render();

        return response()->json([
            'success' => true,
            'html' => $html,
            'lesson_id' => $lesson->id,
            'type' => 'lesson',
            'title' => $lesson->title,
            'duration' => $lesson->duration,
            'navigation' => $navigation,
        ]);
    }

    /**
     * Load quiz.
     */
    public function loadQuiz(Request $request, $courseId, $quizId)
    {
        $user = $this->currentUser();
        $forceRetake = $request->input('retake', false);

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $quiz = Quiz::with(['questions', 'questionBank.items', 'topic.course'])
            ->whereHas('topic', function($query) use ($courseId) {
                $query->where('course_id', $courseId);
            })
            ->find($quizId);

        if (!$quiz) {
            return response()->json(['error' => 'Quiz not found or does not belong to this course'], 404);
        }

        if (!$quiz->topic || $quiz->topic->course_id != $courseId) {
            return response()->json(['error' => 'Quiz does not belong to this course'], 403);
        }

        $courseModel = $quiz->topic->course;
        $navigation = $this->buildNavigationState($user, $enrollment, $courseId, null, 'quiz', $quiz->id);

        if (! $this->userHasTopicAccess($user, $courseModel, $quiz->topic, $enrollment)) {
            $html = view('student.course-access.partials.locked-content', [
                'course' => $courseModel,
                'topic' => $quiz->topic,
                'lesson' => null,
                'lockReason' => 'paid_topic',
                'unlockAt' => null,
            ])->render();

            return response()->json([
                'success' => true,
                'locked' => true,
                'lock_reason' => 'paid_topic',
                'html' => $html,
                'quiz_id' => $quiz->id,
                'type' => 'quiz',
                'title' => $quiz->title,
                'navigation' => $navigation,
            ]);
        }

        $dripLock = $this->checkDripGate($quiz->topic, null, $enrollment);
        if ($dripLock !== null) {
            $html = view('student.course-access.partials.locked-content', [
                'course' => $courseModel,
                'topic' => $quiz->topic,
                'lesson' => null,
                'lockReason' => 'drip',
                'unlockAt' => $dripLock['unlock_at'],
            ])->render();

            return response()->json([
                'success' => true,
                'locked' => true,
                'lock_reason' => 'drip',
                'html' => $html,
                'quiz_id' => $quiz->id,
                'type' => 'quiz',
                'title' => $quiz->title,
                'navigation' => $navigation,
            ]);
        }

        if (!$this->isItemAccessible($user, $enrollment, $courseId, 'quiz', $quizId)) {
            return response()->json([
                'success' => false,
                'error' => 'Please complete the previous lessons/quizzes/assignments before accessing this quiz.',
                'locked' => true,
            ], 403);
        }

        // Materialize randomized Question Bank items on first load if linked and quiz has no static questions yet
        $this->materializeQuestionBankIfNeeded($quiz);

        $completedAttemptsCount = QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quizId)
            ->where('enrollment_id', $enrollment->id)
            ->where('status', 'completed')
            ->count();

        $previousAttempt = QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quizId)
            ->where('enrollment_id', $enrollment->id)
            ->where('status', 'completed')
            ->latest()
            ->first();

        $maxAttempts = (int) ($quiz->max_attempts ?? 0);
        $maxAttemptsReached = $maxAttempts > 0 && $completedAttemptsCount >= $maxAttempts;

        if ($previousAttempt && (($previousAttempt->passed && !$forceRetake) || $maxAttemptsReached)) {
            $resultsData = $this->prepareQuizResultsData($previousAttempt, $quiz);
            $html = view('student.course-access.partials.quiz-results', $resultsData)->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'quiz_id' => $quiz->id,
                'type' => 'quiz',
                'title' => $quiz->title,
                'is_completed' => (bool) $previousAttempt->passed,
                'max_attempts_reached' => $maxAttemptsReached,
                'attempt_id' => $previousAttempt->id,
                'navigation' => $this->buildNavigationState($user, $enrollment, $courseId, null, 'quiz', $quiz->id),
            ]);
        }

        if ($quiz->shuffle_questions) {
            $quiz->setRelation('questions', $quiz->questions->shuffle()->values());
        }

        $activeAttempt = QuizAttempt::with('answers')
            ->where('user_id', $user->id)
            ->where('quiz_id', $quizId)
            ->where('enrollment_id', $enrollment->id)
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();

        $savedAnswers = $activeAttempt ? $activeAttempt->answers->keyBy('question_id') : collect();

        $html = view('student.course-access.partials.quiz-content', compact('quiz', 'previousAttempt', 'activeAttempt', 'savedAnswers'))->render();

        return response()->json([
            'success' => true,
            'html' => $html,
            'quiz_id' => $quiz->id,
            'type' => 'quiz',
            'title' => $quiz->title,
            'is_completed' => false,
            'attempt_id' => $activeAttempt?->id,
            'navigation' => $this->buildNavigationState($user, $enrollment, $courseId, null, 'quiz', $quiz->id),
        ]);
    }

    /**
     * Auto-save a single quiz answer during an active timed attempt (AJAX resilient mid-exam persistence).
     */
    public function saveQuizAnswer(Request $request, $courseId, $quizId)
    {
        $user = $this->currentUser();
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:quiz_questions,id'],
            'selected_answer' => ['nullable', 'integer', 'min:0'],
            'answer_text' => ['nullable', 'string', 'max:10000'],
        ]);

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $quiz = Quiz::whereHas('topic', fn ($q) => $q->where('course_id', $courseId))->findOrFail($quizId);
        $question = $quiz->questions()->findOrFail((int) $validated['question_id']);

        $attempt = QuizAttempt::firstOrCreate(
            [
                'user_id' => $user->id,
                'quiz_id' => $quiz->id,
                'enrollment_id' => $enrollment->id,
                'status' => 'in_progress',
            ],
            [
                'started_at' => now(),
                'score' => 0,
                'passed' => false,
                'source_engine' => 'laravel',
            ]
        );

        QuizAttemptAnswer::updateOrCreate(
            [
                'quiz_attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ],
            [
                'selected_answer' => $validated['selected_answer'] ?? null,
                'answer_text' => $validated['answer_text'] ?? null,
                'is_correct' => false,
            ]
        );

        return response()->json([
            'success' => true,
            'attempt_id' => $attempt->id,
            'question_id' => $question->id,
            'saved_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Load assignment.
     */
    public function loadAssignment(Request $request, $courseId, $assignmentId)
    {
        $user = $this->currentUser();

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $assignment = Assignment::with(['files', 'topic.course'])
            ->whereHas('topic', function($query) use ($courseId) {
                $query->where('course_id', $courseId);
            })
            ->find($assignmentId);

        if (!$assignment) {
            return response()->json(['error' => 'Assignment not found or does not belong to this course'], 404);
        }

        if (!$assignment->topic || $assignment->topic->course_id != $courseId) {
            return response()->json(['error' => 'Assignment does not belong to this course'], 403);
        }

        $courseModel = $assignment->topic->course;
        $navigation = $this->buildNavigationState($user, $enrollment, $courseId, null, 'assignment', $assignment->id);

        if (! $this->userHasTopicAccess($user, $courseModel, $assignment->topic, $enrollment)) {
            $html = view('student.course-access.partials.locked-content', [
                'course' => $courseModel,
                'topic' => $assignment->topic,
                'lesson' => null,
                'lockReason' => 'paid_topic',
                'unlockAt' => null,
            ])->render();

            return response()->json([
                'success' => true,
                'locked' => true,
                'lock_reason' => 'paid_topic',
                'html' => $html,
                'assignment_id' => $assignment->id,
                'type' => 'assignment',
                'title' => $assignment->title,
                'navigation' => $navigation,
            ]);
        }

        $dripLock = $this->checkDripGate($assignment->topic, null, $enrollment);
        if ($dripLock !== null) {
            $html = view('student.course-access.partials.locked-content', [
                'course' => $courseModel,
                'topic' => $assignment->topic,
                'lesson' => null,
                'lockReason' => 'drip',
                'unlockAt' => $dripLock['unlock_at'],
            ])->render();

            return response()->json([
                'success' => true,
                'locked' => true,
                'lock_reason' => 'drip',
                'html' => $html,
                'assignment_id' => $assignment->id,
                'type' => 'assignment',
                'title' => $assignment->title,
                'navigation' => $navigation,
            ]);
        }

        if (!$this->isItemAccessible($user, $enrollment, $courseId, 'assignment', $assignmentId)) {
            return response()->json([
                'success' => false,
                'error' => 'Please complete the previous lessons/quizzes/assignments before accessing this assignment.',
                'locked' => true,
            ], 403);
        }

        $submission = AssignmentSubmission::where('user_id', $user->id)
            ->where('assignment_id', $assignmentId)
            ->where('enrollment_id', $enrollment->id)
            ->with('files')
            ->latest()
            ->first();

        $statusLabels = [
            AssignmentSubmission::STATUS_PENDING => 'Pending',
            AssignmentSubmission::STATUS_GRADED => 'Graded',
            AssignmentSubmission::STATUS_RETURNED => 'Returned',
        ];

        $statusClasses = [
            AssignmentSubmission::STATUS_PENDING => 'pending',
            AssignmentSubmission::STATUS_GRADED => 'graded',
            AssignmentSubmission::STATUS_RETURNED => 'returned',
        ];

        $submissionData = null;
        if ($submission) {
            $submissionData = [
                'status_label' => $statusLabels[$submission->status] ?? ucfirst($submission->status),
                'status_class' => $statusClasses[$submission->status] ?? 'pending',
                'is_graded' => $submission->status === AssignmentSubmission::STATUS_GRADED,
                'can_resubmit' => $submission->status === AssignmentSubmission::STATUS_RETURNED,
                'submitted_at' => $submission->submitted_at ? $submission->submitted_at->format('M d, Y H:i') : null,
            ];
        }

        $html = view('student.course-access.partials.assignment-content', [
            'assignment' => $assignment,
            'submission' => $submission,
            'submissionData' => $submissionData,
        ])->render();

        return response()->json([
            'success' => true,
            'html' => $html,
            'assignment_id' => $assignment->id,
            'type' => 'assignment',
            'title' => $assignment->title,
            'navigation' => $this->buildNavigationState($user, $enrollment, $courseId, null, 'assignment', $assignment->id),
        ]);
    }

    /**
     * Mark complete.
     */
    public function markComplete(Request $request)
    {
        $user = $this->currentUser();
        $lessonId = $request->input('lesson_id');
        $courseId = $request->input('course_id');

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $lesson = Lesson::with('topic')->findOrFail($lessonId);
        if (! $lesson->topic || (int) $lesson->topic->course_id !== (int) $courseId) {
            return response()->json(['success' => false, 'message' => 'Lesson does not belong to this course.'], 403);
        }

        $progress = LessonProgress::firstOrCreate(
            [
                'user_id' => $user->id,
                'lesson_id' => $lessonId,
                'enrollment_id' => $enrollment->id,
            ],
            [
                'is_completed' => false,
                'progress_percentage' => 0,
                'last_accessed_at' => now(),
            ]
        );

        $progress->markComplete();

        $course = Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($courseId);
        $courseCompleted = $this->checkAndUpdateCourseCompletion($user, $enrollment, $course);
        if ($courseCompleted) {
            EvaluateCertificateClearanceJob::dispatch($enrollment->id);
        }

        $allItems = $this->getAllCourseItems($course);

        $currentIndex = $allItems->search(function($item) use ($lessonId) {
            return $item['type'] === 'lesson' && $item['id'] == $lessonId;
        });

        $nextItem = null;
        if (!$courseCompleted && $currentIndex !== false && $currentIndex < $allItems->count() - 1) {
            $potentialNext = $allItems[$currentIndex + 1];
            if ($this->isItemAccessible($user, $enrollment, $courseId, $potentialNext['type'], $potentialNext['id'])) {
                $nextItem = [
                    'item_id' => $potentialNext['id'],
                    'type' => $potentialNext['type'],
                ];
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Lesson marked as complete',
            'next_item' => $nextItem,
            'course_completed' => $courseCompleted,
            'navigation' => $this->buildNavigationState($user, $enrollment, $courseId, $allItems, 'lesson', $lessonId),
        ]);
    }

    /**
     * Update progress.
     */
    public function updateProgress(Request $request)
    {
        $user = $this->currentUser();
        $lessonId = $request->input('lesson_id');
        $percentage = (int) $request->input('percentage', 0);
        $courseId = $request->input('course_id');

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $progress = LessonProgress::firstOrCreate(
            [
                'user_id' => $user->id,
                'lesson_id' => $lessonId,
                'enrollment_id' => $enrollment->id,
            ],
            [
                'is_completed' => false,
                'progress_percentage' => 0,
            ]
        );

        $progress->updateProgress($percentage);

        if ($percentage >= 100) {
            $progress->markComplete();
        }

        return response()->json([
            'success' => true,
            'progress_percentage' => $progress->progress_percentage,
            'is_completed' => $progress->is_completed,
        ]);
    }

    /**
     * Submit quiz.
     */
    public function submitQuiz(SubmitQuizRequest $request)
    {
        $user = $this->currentUser();
        $quizId = $request->input('quiz_id');

        $enrollment = Enrollment::where('user_id', $user->id)
            ->whereHas('course.topics.quizzes', function ($query) use ($quizId) {
                $query->where('quizzes.id', $quizId);
            })
            ->whereIn('status', ['approved', 'completed'])
            ->firstOrFail();

        $quiz = Quiz::with('questions')->findOrFail($quizId);

        $maxAttempts = (int) ($quiz->max_attempts ?? 0);
        if ($maxAttempts > 0) {
            $completedAttempts = QuizAttempt::where('user_id', $user->id)
                ->where('quiz_id', $quizId)
                ->where('enrollment_id', $enrollment->id)
                ->where('status', 'completed')
                ->count();
            if ($completedAttempts >= $maxAttempts) {
                return response()->json([
                    'success' => false,
                    'message' => "Maximum attempts ({$maxAttempts}) reached for this quiz.",
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $attempt = QuizAttempt::where('user_id', $user->id)
                ->where('quiz_id', $quizId)
                ->where('enrollment_id', $enrollment->id)
                ->where('status', 'in_progress')
                ->latest('id')
                ->first();

            if ($attempt) {
                $attempt->update([
                    'completed_at' => now(),
                    'time_taken' => $request->input('time_taken'),
                    'status' => 'completed',
                ]);
            } else {
                $attempt = QuizAttempt::create([
                    'user_id' => $user->id,
                    'quiz_id' => $quizId,
                    'enrollment_id' => $enrollment->id,
                    'started_at' => now(),
                    'completed_at' => now(),
                    'time_taken' => $request->input('time_taken'),
                    'score' => 0,
                    'passed' => false,
                    'status' => 'completed',
                    'source_engine' => 'laravel',
                ]);
            }

            $correctCount = 0;
            $totalQuestions = $quiz->questions->count();

            foreach ($request->input('answers', []) as $answerData) {
                $question = $quiz->questions->find($answerData['question_id']);
                if (!$question) {
                    continue;
                }

                $qType = str_replace('_', '-', strtolower((string) ($question->type ?? 'multiple-choice')));
                $selectedAnswer = isset($answerData['selected_answer']) && $answerData['selected_answer'] !== ''
                    ? (int) $answerData['selected_answer']
                    : null;
                $answerText = isset($answerData['answer_text']) ? trim((string) $answerData['answer_text']) : null;

                $isCorrect = false;
                if ($qType === 'short-answer') {
                    $expected = strtolower(trim((string) ($question->correct_answer_text ?: ($question->options[$question->correct_answer] ?? ''))));
                    $isCorrect = $expected !== '' && strtolower((string) $answerText) === $expected;
                } elseif ($qType === 'essay') {
                    $isCorrect = $answerText !== null && mb_strlen($answerText) >= 10;
                } elseif ($qType === 'matching') {
                    $expectedPairs = $question->options ?? [];
                    $submittedPairs = json_decode((string) $answerText, true);
                    if (is_array($submittedPairs) && is_array($expectedPairs) && count($expectedPairs) > 0) {
                        $matched = 0;
                        foreach ($expectedPairs as $idx => $pair) {
                            $expRight = is_array($pair) ? ($pair['match'] ?? $pair['right'] ?? '') : '';
                            if (strtolower(trim((string) ($submittedPairs[$idx] ?? ''))) === strtolower(trim((string) $expRight))) {
                                $matched++;
                            }
                        }
                        $isCorrect = $matched === count($expectedPairs);
                    }
                } else {
                    $isCorrect = $selectedAnswer !== null && (int) $question->correct_answer === $selectedAnswer;
                }

                if ($isCorrect) {
                    $correctCount++;
                }

                QuizAttemptAnswer::updateOrCreate(
                    [
                        'quiz_attempt_id' => $attempt->id,
                        'question_id' => $question->id,
                    ],
                    [
                        'selected_answer' => $selectedAnswer,
                        'answer_text' => $answerText,
                        'is_correct' => $isCorrect,
                    ]
                );
            }

            $score = $totalQuestions > 0 ? (int) round(($correctCount / $totalQuestions) * 100) : 0;
            $passed = $score >= $quiz->passing_score;

            $attempt->update([
                'score' => $score,
                'passed' => $passed,
                'status' => 'completed',
            ]);

            DB::commit();

            $course = Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($enrollment->course_id);
            $allItems = $this->getAllCourseItems($course);
            $courseCompleted = false;
            $nextItem = null;

            if ($passed) {
                $courseCompleted = $this->checkAndUpdateCourseCompletion($user, $enrollment, $course);
                if ($courseCompleted) {
                    EvaluateCertificateClearanceJob::dispatch($enrollment->id);
                }

                $currentIndex = $allItems->search(function ($item) use ($quizId) {
                    return $item['type'] === 'quiz' && $item['id'] == $quizId;
                });

                if (!$courseCompleted && $currentIndex !== false && $currentIndex < $allItems->count() - 1) {
                    $potentialNext = $allItems[$currentIndex + 1];
                    if ($this->isItemAccessible($user, $enrollment, $enrollment->course_id, $potentialNext['type'], $potentialNext['id'])) {
                        $nextItem = [
                            'item_id' => $potentialNext['id'],
                            'type' => $potentialNext['type'],
                        ];
                    }
                }
            }

            $userProgress = $user->lessonProgress()
                ->where('enrollment_id', $enrollment->id)
                ->get()
                ->keyBy('lesson_id');

            $userQuizAttempts = $user->quizAttempts()
                ->where('enrollment_id', $enrollment->id)
                ->orderBy('passed', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->keyBy('quiz_id');

            $userAssignmentSubmissions = $user->assignmentSubmissions()
                ->where('enrollment_id', $enrollment->id)
                ->orderBy('id', 'asc')
                ->get()
                ->keyBy('assignment_id');

            $resultsData = $this->prepareQuizResultsData($attempt->load('answers.question'), $quiz);
            $html = view('student.course-access.partials.quiz-results', $resultsData)->render();

            return response()->json([
                'success' => true,
                'message' => 'Quiz submitted successfully',
                'html' => $html,
                'score' => $score,
                'passed' => $passed,
                'quiz_id' => $quizId,
                'attempt_id' => $attempt->id,
                'next_item' => $nextItem,
                'course_completed' => $courseCompleted,
                'navigation' => $this->buildNavigationState($user, $enrollment, $enrollment->course_id, $allItems, 'quiz', (int) $quizId),
                'progress_summary' => $this->buildProgressSummary($allItems, $userProgress, $userQuizAttempts, $userAssignmentSubmissions),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit quiz: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Submit assignment.
     */
    public function submitAssignment(SubmitAssignmentRequest $request)
    {
        $user = $this->currentUser();
        $assignmentId = $request->input('assignment_id');

        $enrollment = Enrollment::where('user_id', $user->id)
            ->whereHas('course.topics.assignments', function ($query) use ($assignmentId) {
                $query->where('assignments.id', $assignmentId);
            })
            ->whereIn('status', ['approved', 'completed'])
            ->firstOrFail();

        DB::beginTransaction();
        try {
            $submission = AssignmentSubmission::create([
                'user_id' => $user->id,
                'assignment_id' => $assignmentId,
                'enrollment_id' => $enrollment->id,
                'submission_text' => $request->input('submission_text'),
                'submitted_at' => now(),
                'status' => AssignmentSubmission::STATUS_PENDING,
            ]);

            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $fileData = $this->fileUploadService->uploadAssignmentSubmissionFile($file);
                    
                    $submission->files()->create($fileData);
                }
            }

            DB::commit();

            $course = Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($enrollment->course_id);
            $courseCompleted = $this->checkAndUpdateCourseCompletion($user, $enrollment, $course);
            if ($courseCompleted) {
                EvaluateCertificateClearanceJob::dispatch($enrollment->id);
            }
            
            $allItems = $this->getAllCourseItems($course);
            
            $currentIndex = $allItems->search(function($item) use ($assignmentId) {
                return $item['type'] === 'assignment' && $item['id'] == $assignmentId;
            });

            $nextItem = null;
            if (!$courseCompleted && $currentIndex !== false && $currentIndex < $allItems->count() - 1) {
                $potentialNext = $allItems[$currentIndex + 1];
                if ($this->isItemAccessible($user, $enrollment, $enrollment->course_id, $potentialNext['type'], $potentialNext['id'])) {
                    $nextItem = [
                        'item_id' => $potentialNext['id'],
                        'type' => $potentialNext['type'],
                    ];
                }
            }

            $userProgress = $user->lessonProgress()
                ->where('enrollment_id', $enrollment->id)
                ->get()
                ->keyBy('lesson_id');

            $userQuizAttempts = $user->quizAttempts()
                ->where('enrollment_id', $enrollment->id)
                ->orderBy('passed', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->keyBy('quiz_id');

            $userAssignmentSubmissions = $user->assignmentSubmissions()
                ->where('enrollment_id', $enrollment->id)
                ->orderBy('id', 'asc')
                ->get()
                ->keyBy('assignment_id');

            $html = view('student.course-access.partials.assignment-submission', [
                'submission' => $submission->load('files'),
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Assignment submitted successfully',
                'html' => $html,
                'next_item' => $nextItem,
                'course_completed' => $courseCompleted,
                'navigation' => $this->buildNavigationState($user, $enrollment, $enrollment->course_id, $allItems, 'assignment', (int) $assignmentId),
                'progress_summary' => $this->buildProgressSummary($allItems, $userProgress, $userQuizAttempts, $userAssignmentSubmissions),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit assignment: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get next item.
     */
    public function getNextItem(Request $request, $courseId, $itemId)
    {
        $type = $request->input('type', 'lesson');
        $user = $this->currentUser();

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $course = Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($courseId);

        $allItems = $this->getAllCourseItems($course);

        $currentIndex = $allItems->search(function($item) use ($type, $itemId) {
            return $item['type'] === $type && $item['id'] == $itemId;
        });

        if ($currentIndex === false) {
            return response()->json([
                'success' => false,
                'reason' => 'not_found',
                'message' => 'Current item not found',
            ]);
        }

        if ($currentIndex >= $allItems->count() - 1) {
            return response()->json([
                'success' => false,
                'reason' => 'end',
                'message' => 'You have reached the last item in this course.',
            ]);
        }

        $nextItem = $allItems[$currentIndex + 1];

        // R6.4: Allow smooth Next navigation into locked paid modules so loadLesson() renders the unlock/checkout card
        if ($nextItem['type'] !== 'lesson' && !$this->isItemAccessible($user, $enrollment, $courseId, $nextItem['type'], $nextItem['id'])) {
            return response()->json([
                'success' => false,
                'reason' => 'locked',
                'message' => 'Complete the current item first to unlock the next item.',
            ]);
        }

        return response()->json([
            'success' => true,
            'item_id' => $nextItem['id'],
            'type' => $nextItem['type'],
        ]);
    }

    /**
     * Get previous item.
     */
    public function getPreviousItem(Request $request, $courseId, $itemId)
    {
        $type = $request->input('type', 'lesson');
        $user = $this->currentUser();

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $course = Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($courseId);

        $allItems = $this->getAllCourseItems($course);

        $currentIndex = $allItems->search(function($item) use ($type, $itemId) {
            return $item['type'] === $type && $item['id'] == $itemId;
        });

        if ($currentIndex === false || $currentIndex === 0) {
            return response()->json([
                'success' => false,
                'reason' => 'start',
                'message' => 'You are on the first item of this course.',
            ]);
        }

        $previousItem = $allItems[$currentIndex - 1];
        return response()->json([
            'success' => true,
            'item_id' => $previousItem['id'],
            'type' => $previousItem['type'],
        ]);
    }

    /**
     * View quiz results.
     */
    public function viewQuizResults($courseId, $attemptId)
    {
        $user = $this->currentUser();
        
        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();
        
        $attempt = QuizAttempt::with(['quiz.questions', 'answers.question'])
            ->where('user_id', $user->id)
            ->where('enrollment_id', $enrollment->id)
            ->findOrFail($attemptId);

        $resultsData = $this->prepareQuizResultsData($attempt, $attempt->quiz);
        $html = view('student.course-access.partials.quiz-results', $resultsData)->render();

        return response()->json([
            'success' => true,
            'html' => $html,
        ]);
    }

    /**
     * Prepare quiz results data for view
     */
    private function prepareQuizResultsData($attempt, $quiz)
    {
        $questionsData = [];
        
        foreach ($quiz->questions as $index => $question) {
            $answer = $attempt->answers->where('question_id', $question->id)->first();
            $isCorrect = $answer && $answer->is_correct;
            
            $optionsData = [];
            foreach ((array) ($question->options ?? []) as $optionIndex => $option) {
                $optionLabel = is_array($option)
                    ? trim((string) ($option['prompt'] ?? $option['left'] ?? '') . ' → ' . (string) ($option['match'] ?? $option['right'] ?? ''))
                    : (string) $option;

                $optionsData[] = [
                    'index' => $optionIndex,
                    'text' => $optionLabel,
                    'is_correct' => is_array($option) ? $isCorrect : ($optionIndex == $question->correct_answer),
                    'is_selected' => is_array($option) ? true : ($optionIndex == ($answer->selected_answer ?? null)),
                    'is_wrong' => ! $isCorrect && ! is_array($option) && ($optionIndex == ($answer->selected_answer ?? null)),
                ];
            }
            
            $questionsData[] = [
                'question' => $question,
                'answer' => $answer,
                'answer_text' => $answer?->answer_text,
                'expected_text' => $question->correct_answer_text,
                'explanation' => $question->explanation,
                'is_correct' => $isCorrect,
                'index' => $index,
                'options' => $optionsData,
            ];
        }
        
        return [
            'attempt' => $attempt,
            'quiz' => $quiz,
            'questionsData' => $questionsData,
            'correctAnswersCount' => $attempt->answers->where('is_correct', true)->count(),
        ];
    }

    /**
     * Materialize randomized Question Bank items on first load if linked and quiz has no static questions yet.
     */
    private function materializeQuestionBankIfNeeded(Quiz $quiz): void
    {
        if (! $quiz->questions->isEmpty()) {
            return;
        }
        $quiz->loadMissing('questionBank.items');
        if (! $quiz->questionBank || $quiz->questionBank->items->isEmpty()) {
            return;
        }

        $pullCount = max(1, (int) ($quiz->random_questions_count ?: 10));
        $drawn = $quiz->questionBank->items()->inRandomOrder()->limit($pullCount)->get();
        foreach ($drawn as $idx => $item) {
            $options = is_array($item->options) ? array_values($item->options) : [];
            $correctIdx = is_numeric($item->correct_answer) ? (int) $item->correct_answer : 0;
            $correctText = null;
            if (! is_numeric($item->correct_answer)) {
                $matchedIdx = array_search(strtolower(trim((string) $item->correct_answer)), array_map(fn ($o) => strtolower(trim((string) $o)), $options), true);
                if ($matchedIdx !== false) {
                    $correctIdx = (int) $matchedIdx;
                } else {
                    $correctText = (string) $item->correct_answer;
                }
            }
            QuizQuestion::create([
                'quiz_id' => $quiz->id,
                'question' => $item->question,
                'type' => str_replace('_', '-', (string) ($item->type ?: 'multiple-choice')),
                'options' => $options,
                'correct_answer' => $correctIdx,
                'correct_answer_text' => $correctText,
                'explanation' => $item->explanation,
                'marks' => (int) ($item->marks ?? 1),
                'order' => $idx,
            ]);
        }
        $quiz->load('questions');
    }

    /**
     * Format assignment submission status metadata consistently across initial & AJAX loads.
     */
    private function formatAssignmentSubmissionData(AssignmentSubmission $submission): array
    {
        $statusLabels = [
            AssignmentSubmission::STATUS_PENDING => 'Pending',
            AssignmentSubmission::STATUS_GRADED => 'Graded',
            AssignmentSubmission::STATUS_RETURNED => 'Returned',
        ];

        $statusClasses = [
            AssignmentSubmission::STATUS_PENDING => 'pending',
            AssignmentSubmission::STATUS_GRADED => 'graded',
            AssignmentSubmission::STATUS_RETURNED => 'returned',
        ];

        return [
            'status_label' => $statusLabels[$submission->status] ?? ucfirst($submission->status),
            'status_class' => $statusClasses[$submission->status] ?? 'pending',
            'is_graded' => $submission->status === AssignmentSubmission::STATUS_GRADED,
            'can_resubmit' => $submission->status === AssignmentSubmission::STATUS_RETURNED,
            'submitted_at' => $submission->submitted_at ? $submission->submitted_at->format('M d, Y H:i') : null,
        ];
    }

    /**
     * Prepare lesson video data for view
     */
    private function prepareLessonVideoData($lesson)
    {
        $videoData = [
            'type' => $lesson->video_type,
            'url' => null,
            'mime_type' => 'video/mp4',
            'is_hls' => false,
            'hls_status' => $lesson->hls_status,
            'storage_disk' => $lesson->storage_disk ?? 'public',
            'embed_url' => null,
            'is_youtube' => false,
            'is_vimeo' => false,
            'is_moodle' => false,
            'moodle_launch_url' => null,
            'moodle_course_id' => $lesson->moodle_course_id,
            'moodle_cmid' => $lesson->moodle_cmid,
            'youtube_id' => null,
            'vimeo_id' => null,
            'is_live' => (bool) $lesson->is_live,
            'live_class' => null,
            'source_label' => 'SCLMS Native Stream',
        ];

        // If this is a live lesson, attach live class data
        if ($lesson->is_live && $lesson->liveClass) {
            $lc = $lesson->liveClass;
            $videoData['live_class'] = [
                'id' => $lc->id,
                'status' => $lc->status,
                'title' => $lc->title,
                'join_url' => $lc->join_url,
                'scheduled_at' => $lc->scheduled_at?->toIso8601String(),
                'scheduled_at_formatted' => $lc->scheduled_at?->format('M d, Y · h:i A'),
                'duration_minutes' => $lc->duration_minutes,
                'minutes_until' => $lc->minutes_until,
                'is_currently_live' => $lc->is_currently_live,
                'is_upcoming' => $lc->is_upcoming,
                'recording_url' => $lc->recording_url,
                'recording_video_url' => $lc->recording_video_url,
            ];

            // If live class ended and has a recording, serve natively in SCLMS Player
            if ($lc->status === 'ended') {
                if ($lc->recording_video_path) {
                    $videoData['type'] = 'upload';
                    $videoData['url'] = $lc->recording_video_url;
                    $videoData['source_label'] = 'SCLMS Live Recording';
                } elseif ($lc->recording_url && ! preg_match('/(youtube\.com|youtu\.be|vimeo\.com)/i', $lc->recording_url)) {
                    $videoData['type'] = 'url';
                    $videoData['url'] = $lc->recording_url;
                    if (str_ends_with(strtolower(strtok($lc->recording_url, '?') ?: $lc->recording_url), '.m3u8')) {
                        $videoData['is_hls'] = true;
                        $videoData['mime_type'] = 'application/x-mpegURL';
                    }
                    $videoData['source_label'] = 'SCLMS Live Recording';
                }
            }

            return $videoData;
        }

        if (in_array($lesson->video_type, ['moodle', 'interactive', 'h5p', 'scorm'], true)) {
            $videoData['is_moodle'] = true;
            $user = $this->currentUser();
            $launchUrl = $user
                ? app(\App\Services\MoodleBridgeService::class)->buildProxiedInteractiveLaunchUrl($user, $lesson)
                : ($lesson->moodle_launch_url ?: $lesson->getRawOriginal('video_url'));
            $videoData['moodle_launch_url'] = $launchUrl;
            $videoData['url'] = $launchUrl;
            $videoData['source_label'] = 'OUT Interactive Learning Lab';
            if ($user) {
                $prog = \App\Models\LessonProgress::where('user_id', $user->id)
                    ->where('lesson_id', $lesson->id)
                    ->first();
                $videoData['moodle_score'] = $prog?->moodle_score;
                $videoData['moodle_completed_at'] = optional($prog?->moodle_completed_at)->format('M d, Y · h:i A');
            }

            return $videoData;
        }

        if ($lesson->video_path || ($lesson->hls_status === 'ready' && $lesson->hls_manifest_path)) {
            $descriptor = app(\App\Services\RustFsMediaService::class)->getLessonPlaybackDescriptor($lesson);
            $videoData['type'] = in_array($lesson->video_type, ['upload', 'rustfs'], true) ? $lesson->video_type : 'rustfs';
            $videoData['is_hls'] = $descriptor['is_hls'];
            $videoData['hls_renditions'] = $descriptor['hls_renditions'] ?? ($lesson->hls_renditions ?? []);
            $videoData['mime_type'] = $descriptor['mime_type'] ?: 'video/mp4';
            $videoData['url'] = $descriptor['url'] ?: ($lesson->video_path ? url('/api/video/stream?path=' . urlencode(ltrim($lesson->video_path, '/'))) : null);
            $videoData['source_label'] = $videoData['is_hls'] ? 'OUT Adaptive HLS Vault' : 'OUT Sovereign Stream';
        } elseif ($lesson->video_type === 'url' && $lesson->getRawOriginal('video_url')) {
            $rawUrl = trim((string) $lesson->getRawOriginal('video_url'));
            if (preg_match('/(youtube\.com|youtu\.be|vimeo\.com)/i', $rawUrl)) {
                $fallbackRel = 'assets/media/lmsout-overview.mp4';
                if (is_file(public_path($fallbackRel))) {
                    $videoData['type'] = 'upload';
                    $videoData['url'] = asset($fallbackRel);
                    $videoData['mime_type'] = 'video/mp4';
                    $videoData['source_label'] = 'SCLMS Native Stream';
                }
            } else {
                $videoData['url'] = $rawUrl;
                $cleanUrl = strtolower(strtok($rawUrl, '?') ?: $rawUrl);
                if (str_ends_with($cleanUrl, '.m3u8')) {
                    $videoData['is_hls'] = true;
                    $videoData['mime_type'] = 'application/x-mpegURL';
                }
            }
        }

        return $videoData;
    }

    /**
     * View assignment submission.
     */
    public function viewAssignmentSubmission($courseId, $submissionId)
    {
        $user = $this->currentUser();

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $submission = AssignmentSubmission::with('files')
            ->where('user_id', $user->id)
            ->where('enrollment_id', $enrollment->id)
            ->findOrFail($submissionId);

        $html = view('student.course-access.partials.assignment-submission', [
            'submission' => $submission,
        ])->render();

        return response()->json([
            'success' => true,
            'html' => $html,
        ]);
    }

    /**
     * Search content.
     */
    public function searchContent(Request $request, $courseId)
    {
        $user = $this->currentUser();
        $query = $request->input('q', '');

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->firstOrFail();

        $course = Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($courseId);

        $results = [];

        foreach ($course->topics as $topic) {
            foreach ($topic->lessons as $lesson) {
                if (stripos($lesson->title, $query) !== false || stripos($lesson->description ?? '', $query) !== false) {
                    $results[] = [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'type' => 'lesson',
                        'topic' => $topic->title,
                    ];
                }
            }

            foreach ($topic->quizzes as $quiz) {
                if (stripos($quiz->title, $query) !== false || stripos($quiz->description ?? '', $query) !== false) {
                    $results[] = [
                        'id' => $quiz->id,
                        'title' => $quiz->title,
                        'type' => 'quiz',
                        'topic' => $topic->title,
                    ];
                }
            }

            foreach ($topic->assignments as $assignment) {
                if (stripos($assignment->title, $query) !== false || stripos($assignment->description ?? '', $query) !== false) {
                    $results[] = [
                        'id' => $assignment->id,
                        'title' => $assignment->title,
                        'type' => 'assignment',
                        'topic' => $topic->title,
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    /**
     * Check whether the enrolled student has settled payment in full for this course.
     */
    private function isCoursePaidInFull(User $user, Enrollment $enrollment, Course $course): bool
    {
        $invoices = Invoice::withoutGlobalScope('branch')
            ->where('payment_status', '!=', 'cancelled')
            ->where(function ($query) use ($user, $enrollment, $course): void {
                $query->where('enrollment_id', $enrollment->id)
                    ->orWhere(function ($q) use ($user, $course): void {
                        $q->where('user_id', $user->id)
                            ->where('course_id', $course->id);
                    });
            })
            ->get();

        if ($invoices->isNotEmpty()) {
            $hasOutstandingBalance = $invoices->contains(function (Invoice $invoice): bool {
                return (float) $invoice->balance > 0.01
                    || in_array($invoice->payment_status, ['unpaid', 'partial'], true);
            });

            return ! $hasOutstandingBalance
                && $invoices->contains(fn (Invoice $invoice): bool => $invoice->payment_status === 'paid');
        }

        return Payment::withoutGlobalScope('branch')
            ->where('user_id', $user->id)
            ->where('status', Payment::STATUS_COMPLETED)
            ->where(function ($query) use ($enrollment, $course): void {
                $query->where('enrollment_id', $enrollment->id)
                    ->when($enrollment->payment_id, fn ($q) => $q->orWhere('id', $enrollment->payment_id))
                    ->orWhereHas('bundle.courses', fn ($bq) => $bq->where('courses.id', $course->id));
            })
            ->exists();
    }

    /**
     * Check if an item is accessible (course paid in full, completed, or all previous items completed).
     */
    private function isItemAccessible($user, $enrollment, $courseId, $type, $itemId, ?Course $course = null, ?bool $paidInFull = null)
    {
        // 1. If course is already marked completed, all items remain unlocked
        if ($enrollment->status === Enrollment::STATUS_COMPLETED) {
            return true;
        }

        // 2. If student has already completed this item, it is always accessible
        if ($this->isItemCompleted($user, $enrollment, $type, $itemId)) {
            return true;
        }

        $course = $course ?? Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($courseId);
        $allItems = $this->getAllCourseItems($course);

        $currentIndex = $allItems->search(function ($item) use ($type, $itemId) {
            return $item['type'] === $type && $item['id'] == $itemId;
        });

        if ($currentIndex === false) {
            return false;
        }

        // 2b. Enforce topic conditional learning path prerequisites when configured
        $targetTopic = null;
        $targetTopicIndex = null;
        $orderedTopics = $course->topics->sortBy('order')->values();
        foreach ($orderedTopics as $tIdx => $topic) {
            $inTopic = ($type === 'lesson' && $topic->lessons->contains('id', $itemId))
                || ($type === 'quiz' && $topic->quizzes->contains('id', $itemId))
                || ($type === 'assignment' && $topic->assignments->contains('id', $itemId));
            if ($inTopic) {
                $targetTopic = $topic;
                $targetTopicIndex = $tIdx;
                break;
            }
        }
        if ($targetTopic && is_array($targetTopic->unlock_rule) && ! empty($targetTopic->unlock_rule['type']) && $targetTopicIndex > 0) {
            $prevTopic = $orderedTopics->get($targetTopicIndex - 1);
            if ($prevTopic) {
                $minScore = (int) ($targetTopic->unlock_rule['min_score'] ?? 0);
                foreach ($prevTopic->lessons as $pl) {
                    if (! $this->isItemCompleted($user, $enrollment, 'lesson', $pl->id)) {
                        return false;
                    }
                }
                foreach ($prevTopic->quizzes as $pq) {
                    $bestAttempt = QuizAttempt::where('user_id', $user->id)
                        ->where('quiz_id', $pq->id)
                        ->where('enrollment_id', $enrollment->id)
                        ->orderByDesc('score')
                        ->first();
                    if (! $bestAttempt || ($minScore > 0 && (float) $bestAttempt->score < $minScore) || ($minScore === 0 && ! $bestAttempt->passed)) {
                        return false;
                    }
                }
                foreach ($prevTopic->assignments as $pa) {
                    if (! $this->isItemCompleted($user, $enrollment, 'assignment', $pa->id)) {
                        return false;
                    }
                }
            }
        }

        // 2c. Enforce pay-per-topic & drip schedule gates
        if ($targetTopic) {
            $targetLesson = $type === 'lesson' ? $targetTopic->lessons->firstWhere('id', $itemId) : null;
            $isFreeSample = $targetLesson && ($targetLesson->is_free || $targetLesson->is_preview);

            if (! $isFreeSample && ! $this->userHasTopicAccess($user, $course, $targetTopic, $enrollment)) {
                return false;
            }
            if ($this->checkDripGate($targetTopic, $targetLesson, $enrollment) !== null) {
                return false;
            }

            // Free preview sub-topics are always directly accessible inside paid modules
            if ($isFreeSample) {
                return true;
            }

            // In modular (mixed free/paid) courses, allow direct entry into any unlocked free or purchased module
            $hasModularPricing = $course->topics->contains(fn ($t) => ! $t->is_free && (float) $t->price > 0);
            if ($hasModularPricing && $this->userHasTopicAccess($user, $course, $targetTopic, $enrollment)) {
                return true;
            }
        }

        // 3. When the entire course fee has been paid in full, unlock all non-gated modules and items freely
        if ($paidInFull ?? $this->isCoursePaidInFull($user, $enrollment, $course)) {
            return true;
        }

        if ($currentIndex === 0) {
            return true;
        }

        // 4. If student already completed any subsequent item in the curriculum, this item must not be locked
        for ($k = $currentIndex + 1; $k < $allItems->count(); $k++) {
            $futureItem = $allItems[$k];
            if ($this->isItemCompleted($user, $enrollment, $futureItem['type'], $futureItem['id'])) {
                return true;
            }
        }

        for ($i = 0; $i < $currentIndex; $i++) {
            $previousItem = $allItems[$i];

            if (! $this->isItemCompleted($user, $enrollment, $previousItem['type'], $previousItem['id'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check whether the learner has access to a CourseTopic (free topic, full-course enrollment, or topic-specific enrollment).
     */
    private function userHasTopicAccess(User $user, Course $course, ?\App\Models\CourseTopic $topic, Enrollment $primaryEnrollment): bool
    {
        if (! $topic || $topic->is_free || (float) $topic->price <= 0) {
            return true;
        }

        if ($primaryEnrollment->course_topic_id === null && in_array($primaryEnrollment->status, [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED], true)) {
            return true;
        }

        return Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED])
            ->where(function ($q) use ($topic) {
                $q->whereNull('course_topic_id')
                    ->orWhere('course_topic_id', $topic->id);
            })
            ->exists();
    }

    /**
     * Check whether a topic or lesson is currently gated by drip_date or drip_days.
     *
     * @return array{unlock_at:\Illuminate\Support\Carbon}|null
     */
    private function checkDripGate(?\App\Models\CourseTopic $topic, ?Lesson $lesson, Enrollment $enrollment): ?array
    {
        $now = now();
        $baseDate = $enrollment->enrolled_at ?? $enrollment->created_at ?? $now;

        foreach ([$lesson, $topic] as $entity) {
            if (! $entity) {
                continue;
            }
            if (! empty($entity->drip_date)) {
                $unlockAt = \Illuminate\Support\Carbon::parse($entity->drip_date);
                if ($unlockAt->isFuture()) {
                    return ['unlock_at' => $unlockAt];
                }
            }
            if (! empty($entity->drip_days) && (int) $entity->drip_days > 0) {
                $unlockAt = $baseDate->copy()->addDays((int) $entity->drip_days);
                if ($unlockAt->isFuture()) {
                    return ['unlock_at' => $unlockAt];
                }
            }
        }

        return null;
    }

    /**
     * Get all course items in sequential order
     */
    private function getAllCourseItems($course)
    {
        $items = collect();
        
        foreach ($course->topics as $topic) {
            foreach ($topic->lessons->sortBy('order') as $lesson) {
                $items->push([
                    'id' => $lesson->id,
                    'type' => 'lesson',
                    'order' => $lesson->order,
                    'topic_order' => $topic->order ?? 0,
                ]);
            }
            
            foreach ($topic->quizzes->sortBy('order') as $quiz) {
                $items->push([
                    'id' => $quiz->id,
                    'type' => 'quiz',
                    'order' => $quiz->order,
                    'topic_order' => $topic->order ?? 0,
                ]);
            }
            
            foreach ($topic->assignments->sortBy('order') as $assignment) {
                $items->push([
                    'id' => $assignment->id,
                    'type' => 'assignment',
                    'order' => $assignment->order,
                    'topic_order' => $topic->order ?? 0,
                ]);
            }
        }
        
        return $items->sortBy([
            ['topic_order', 'asc'],
            ['order', 'asc'],
        ])->values();
    }

    /**
     * Refresh sidebar with updated accessibility data
     */
    public function refreshSidebar(Request $request, $courseId)
    {
        $user = $this->currentUser();
        $activeType = $request->query('active_type');
        $activeId = (int) $request->query('active_id');

        $course = Course::with([
            'topics.lessons.liveClass',
            'topics.lessons.attachments',
            'topics.quizzes.questions',
            'topics.quizzes.questionBank.items',
            'topics.assignments.files',
            'instructor'
        ])->findOrFail($courseId);

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->orderByRaw('CASE WHEN course_topic_id IS NULL THEN 0 ELSE 1 END')
            ->first();

        if (! $enrollment) {
            if ($course->requiresApplicantForm()) {
                return redirect()->route('courses.apply', $course->id);
            }

            $isCourseFree = $course->pricing_model === 'free' || (float) ($course->sale_price > 0 ? $course->sale_price : $course->regular_price) <= 0;
            $starterTopic = $course->topics->sortBy('order')->first(fn ($t) => $t->is_free || (float) $t->price <= 0);

            if ($isCourseFree) {
                $enrollment = Enrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'course_topic_id' => null,
                    'status' => Enrollment::STATUS_APPROVED,
                    'enrolled_at' => now(),
                ]);
                \App\Jobs\EnrolLearnerInEngineJob::dispatch($user->id, $course->id);
            } elseif ($starterTopic) {
                $enrollment = Enrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'course_topic_id' => $starterTopic->id,
                    'status' => Enrollment::STATUS_APPROVED,
                    'enrolled_at' => now(),
                ]);
                \App\Jobs\EnrolLearnerInEngineJob::dispatch($user->id, $course->id);
            } else {
                // Virtual preview/modular shell so learner can inspect modules & unlock individual topics cleanly
                $enrollment = new Enrollment([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'course_topic_id' => 0,
                    'status' => Enrollment::STATUS_APPROVED,
                    'enrolled_at' => now(),
                ]);
                $enrollment->id = 0;
            }
        }

        $userProgress = $user->lessonProgress()
            ->where('enrollment_id', $enrollment->id)
            ->get()
            ->keyBy('lesson_id');

        $userQuizAttempts = $user->quizAttempts()
            ->where('enrollment_id', $enrollment->id)
            ->orderBy('passed', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->keyBy('quiz_id');

        $userAssignmentSubmissions = $user->assignmentSubmissions()
            ->where('enrollment_id', $enrollment->id)
            ->orderBy('id', 'asc')
            ->get()
            ->keyBy('assignment_id');

        $accessibleItems = [];
        $allItems = $this->getAllCourseItems($course);
        $paidInFull = $this->isCoursePaidInFull($user, $enrollment, $course);
        foreach ($allItems as $item) {
            $accessibleItems[$item['type'] . '_' . $item['id']] = $this->isItemAccessible($user, $enrollment, $courseId, $item['type'], $item['id'], $course, $paidInFull);
        }

        $topicsData = [];
        foreach ($course->topics as $index => $topic) {
            $progressStats = $topic->getProgressStats($userProgress, $userQuizAttempts, $userAssignmentSubmissions);

            $itemsData = [];

            foreach ($topic->lessons as $lesson) {
                $progress = $userProgress[$lesson->id] ?? null;
                $itemsData[] = [
                    'id' => $lesson->id,
                    'type' => 'lesson',
                    'order' => $lesson->order ?? 0,
                    'title' => $lesson->title,
                    'duration_formatted' => $lesson->formatted_duration,
                    'is_completed' => $progress && $progress->is_completed,
                    'is_active' => $activeType === 'lesson' && (int) $lesson->id === $activeId,
                    'is_accessible' => $accessibleItems['lesson_' . $lesson->id] ?? false,
                    'is_live' => (bool) $lesson->is_live,
                    'live_status' => ($lesson->is_live && $lesson->liveClass) ? $lesson->liveClass->status : null,
                ];
            }

            foreach ($topic->quizzes as $quiz) {
                $attempt = $userQuizAttempts[$quiz->id] ?? null;
                $itemsData[] = [
                    'id' => $quiz->id,
                    'type' => 'quiz',
                    'order' => $quiz->order ?? 0,
                    'title' => $quiz->title,
                    'duration_formatted' => '',
                    'is_completed' => $attempt && $attempt->passed,
                    'is_active' => $activeType === 'quiz' && (int) $quiz->id === $activeId,
                    'is_accessible' => $accessibleItems['quiz_' . $quiz->id] ?? false,
                ];
            }

            foreach ($topic->assignments as $assignment) {
                $submission = $userAssignmentSubmissions[$assignment->id] ?? null;
                $itemsData[] = [
                    'id' => $assignment->id,
                    'type' => 'assignment',
                    'order' => $assignment->order ?? 0,
                    'title' => $assignment->title,
                    'duration_formatted' => '',
                    'is_completed' => $submission !== null,
                    'is_active' => $activeType === 'assignment' && (int) $assignment->id === $activeId,
                    'is_accessible' => $accessibleItems['assignment_' . $assignment->id] ?? false,
                ];
            }

            usort($itemsData, fn ($a, $b) => ($a['order'] <=> $b['order']));

            $topicsData[] = [
                'topic' => $topic,
                'index' => $index,
                'progress' => $progressStats,
                'items' => $itemsData,
            ];
        }

        $html = view('student.course-access.partials.sidebar', [
            'course' => $course,
            'topicsData' => $topicsData,
        ])->render();

        return response()->json([
            'success' => true,
            'html' => $html,
            'accessibleItems' => $accessibleItems,
            'progress_summary' => $this->buildProgressSummary($allItems, $userProgress, $userQuizAttempts, $userAssignmentSubmissions),
        ]);
    }

    /**
     * Check if an item is completed
     */
    /**
     * Check if course is fully completed
     */
    private function isCourseCompleted($user, $enrollment, $course)
    {
        $allItems = $this->getAllCourseItems($course);
        
        if ($allItems->isEmpty()) {
            return false;
        }
        
        foreach ($allItems as $item) {
            if (!$this->isItemCompleted($user, $enrollment, $item['type'], $item['id'])) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Check and update course completion status
     */
    private function checkAndUpdateCourseCompletion($user, $enrollment, $course)
    {
        if ($enrollment->status !== Enrollment::STATUS_COMPLETED && $this->isCourseCompleted($user, $enrollment, $course)) {
            $enrollment->update([
                'status' => Enrollment::STATUS_COMPLETED,
            ]);
            $enrollment->refresh();
            return true;
        }
        return false;
    }

    /**
     * Check condition: Is item completed.
     */
    private function isItemCompleted($user, $enrollment, $type, $itemId)
    {
        if ($type === 'lesson') {
            $progress = LessonProgress::where('user_id', $user->id)
                ->where('lesson_id', $itemId)
                ->where('enrollment_id', $enrollment->id)
                ->first();
            
            return $progress && $progress->is_completed;
        } elseif ($type === 'quiz') {
            $attempt = QuizAttempt::where('user_id', $user->id)
                ->where('quiz_id', $itemId)
                ->where('enrollment_id', $enrollment->id)
                ->where('passed', true)
                ->first();
            
            return $attempt !== null;
        } elseif ($type === 'assignment') {
            $submission = AssignmentSubmission::where('user_id', $user->id)
                ->where('assignment_id', $itemId)
                ->where('enrollment_id', $enrollment->id)
                ->first();
            
            return $submission !== null;
        }
        
        return false;
    }

    /**
     * Show course completion page
     */
    public function showCompletionPage($courseId)
    {
        $user = $this->currentUser();
        
        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->where('status', Enrollment::STATUS_COMPLETED)
            ->firstOrFail();

        $course = Course::with([
            'topics.lessons',
            'topics.quizzes',
            'topics.assignments',
            'instructor'
        ])->findOrFail($courseId);

        $totalLessons = $course->topics->flatMap->lessons->count();
        $totalQuizzes = $course->topics->flatMap->quizzes->count();
        $totalAssignments = $course->topics->flatMap->assignments->count();
        
        $completedLessons = $user->lessonProgress()
            ->where('enrollment_id', $enrollment->id)
            ->where('is_completed', true)
            ->count();
        
        $passedQuizzes = $user->quizAttempts()
            ->where('enrollment_id', $enrollment->id)
            ->where('passed', true)
            ->distinct()
            ->count('quiz_id');
        
        $submittedAssignments = $user->assignmentSubmissions()
            ->where('enrollment_id', $enrollment->id)
            ->distinct()
            ->count('assignment_id');

        return view('student.course-completion', compact(
            'course',
            'enrollment',
            'user',
            'totalLessons',
            'totalQuizzes',
            'totalAssignments',
            'completedLessons',
            'passedQuizzes',
            'submittedAssignments'
        ));
    }

    /**
     * Generate and download certificate as PDF
     */
    public function downloadCertificate($courseId)
    {
        $user = $this->currentUser();
        
        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->where('status', Enrollment::STATUS_COMPLETED)
            ->firstOrFail();

        $course = Course::with(['instructor', 'certificateTemplate'])->findOrFail($courseId);

        $certificateData = [
            'enrollment_id' => $enrollment->id,
            'template' => ($course->certificateTemplate && $course->certificateTemplate->is_active) ? $course->certificateTemplate : null,
            'student_name' => $user->name,
            'course_title' => $course->title,
            'instructor_name' => $course->instructor?->name ?? 'OUT Faculty',
            'completion_date' => $enrollment->updated_at->format('F d, Y'),
            'certificate_number' => $enrollment->certificate_serial ?: ('CERT-' . str_pad($enrollment->id, 6, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(md5($user->id . $course->id), 0, 6))),
            'background_base64' => $this->certificateBackgroundBase64(),
        ];

        $pdf = Pdf::loadView('student.certificate', $certificateData)
            ->setPaper('a4', 'landscape')
            ->setOption('enable-local-file-access', true)
            ->setOption('isRemoteEnabled', true)
            ->setOption('enable_remote', true)
            ->setOption('margin-top', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('margin-right', 0);

        $filename = 'certificate-' . Str::slug($course->title) . '-' . date('Y-m-d') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Certificate background base64.
     */
    private function certificateBackgroundBase64(): ?string
    {
        $path = public_path('assets/front/img/certificate.png');

        if (! file_exists($path)) {
            return null;
        }

        return base64_encode(file_get_contents($path));
    }

    /**
     * Find a course item model (lesson, quiz, assignment) from loaded course relations.
     */
    private function findCourseItemModel(Course $course, string $type, int $itemId)
    {
        foreach ($course->topics as $topic) {
            if ($type === 'lesson') {
                $match = $topic->lessons->firstWhere('id', $itemId);
                if ($match) {
                    return $match;
                }
            } elseif ($type === 'quiz') {
                $match = $topic->quizzes->firstWhere('id', $itemId);
                if ($match) {
                    return $match;
                }
            } elseif ($type === 'assignment') {
                $match = $topic->assignments->firstWhere('id', $itemId);
                if ($match) {
                    return $match;
                }
            }
        }

        return null;
    }

    /**
     * Determine whether an item is completed using already-fetched progress collections.
     */
    private function isItemCompletedFromCollections(string $type, int $itemId, $userProgress, $userQuizAttempts, $userAssignmentSubmissions): bool
    {
        if ($type === 'lesson') {
            $progress = $userProgress[$itemId] ?? null;
            return (bool) ($progress && $progress->is_completed);
        }

        if ($type === 'quiz') {
            $attempt = $userQuizAttempts[$itemId] ?? null;
            return (bool) ($attempt && $attempt->passed);
        }

        if ($type === 'assignment') {
            return isset($userAssignmentSubmissions[$itemId]);
        }

        return false;
    }

    /**
     * Build course completion summary counts and percentage.
     */
    private function buildProgressSummary($allItems, $userProgress, $userQuizAttempts, $userAssignmentSubmissions): array
    {
        $total = $allItems->count();
        $completed = 0;

        foreach ($allItems as $item) {
            if ($this->isItemCompletedFromCollections($item['type'], (int) $item['id'], $userProgress, $userQuizAttempts, $userAssignmentSubmissions)) {
                $completed++;
            }
        }

        return [
            'total_items' => $total,
            'completed_items' => $completed,
            'percentage' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
        ];
    }

    /**
     * Build previous/next button state for the active curriculum item.
     */
    private function buildNavigationState($user, $enrollment, $courseId, $allItems, string $currentType, int $currentId): array
    {
        $course = null;
        if (! $allItems) {
            $course = Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($courseId);
            $allItems = $this->getAllCourseItems($course);
        }

        $currentIndex = $allItems->search(function ($item) use ($currentType, $currentId) {
            return $item['type'] === $currentType && (int) $item['id'] === $currentId;
        });

        $previousItem = ($currentIndex !== false && $currentIndex > 0) ? $allItems[$currentIndex - 1] : null;
        $nextItem = ($currentIndex !== false && $currentIndex < $allItems->count() - 1) ? $allItems[$currentIndex + 1] : null;

        return [
            'has_previous' => $previousItem !== null,
            'has_next' => $nextItem !== null,
            'next_accessible' => $nextItem !== null
                ? $this->isItemAccessible($user, $enrollment, $courseId, $nextItem['type'], $nextItem['id'], $course)
                : false,
            'previous_item' => $previousItem ? ['type' => $previousItem['type'], 'id' => $previousItem['id']] : null,
            'next_item' => $nextItem ? ['type' => $nextItem['type'], 'id' => $nextItem['id']] : null,
        ];
    }

    /**
     * Current user.
     */
    private function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Build unified native Gradebook, XP & Certificate clearance summary.
     */
    private function buildCourseGradebook(
        Course $course,
        Enrollment $enrollment,
        bool $isCompleted,
        $userProgress,
        $userQuizAttempts,
        $userAssignmentSubmissions
    ): array {
        $rows = [];
        $earnedXp = 0;
        $totalXp = 0;

        foreach ($course->topics->sortBy('order') as $topic) {
            $topicXp = (int) ($topic->xp_points ?? 20);
            $totalXp += $topicXp;
            $topicStats = $topic->getProgressStats($userProgress, $userQuizAttempts, $userAssignmentSubmissions);
            if ($topicStats['total_items'] > 0 && $topicStats['completed_items'] >= $topicStats['total_items']) {
                $earnedXp += $topicXp;
            }

            foreach ($topic->lessons->sortBy('order') as $lesson) {
                $lp = $userProgress[$lesson->id] ?? null;
                $xp = (int) ($lesson->xp_points ?? 10);
                $totalXp += $xp;
                if ($lp && $lp->is_completed) {
                    $earnedXp += $xp;
                }
                if (in_array($lesson->lesson_type, ['interactive', 'checklist', 'table', 'board'], true) || $lesson->moodle_cmid) {
                    $rows[] = [
                        'module' => $topic->title,
                        'title' => $lesson->title,
                        'category' => ucfirst($lesson->lesson_type ?: 'Interactive'),
                        'score' => $lp?->moodle_score !== null ? number_format((float) $lp->moodle_score, 0) . '%' : ($lp && $lp->is_completed ? '100%' : '—'),
                        'status' => ($lp && $lp->is_completed) ? 'Completed' : 'Pending',
                        'xp' => ($lp && $lp->is_completed) ? $xp : 0,
                    ];
                }
            }

            foreach ($topic->quizzes->sortBy('order') as $quiz) {
                $attempt = $userQuizAttempts[$quiz->id] ?? null;
                $xp = (int) ($quiz->xp_points ?? 25);
                $totalXp += $xp;
                if ($attempt && $attempt->passed) {
                    $earnedXp += $xp;
                }
                $rows[] = [
                    'module' => $topic->title,
                    'title' => $quiz->title,
                    'category' => 'Quiz (Pass ' . (int) $quiz->passing_score . '%)',
                    'score' => $attempt ? number_format((float) $attempt->score, 0) . '%' : '—',
                    'status' => $attempt ? ($attempt->passed ? 'Passed' : 'Retry Needed') : 'Not Attempted',
                    'xp' => ($attempt && $attempt->passed) ? $xp : 0,
                ];
            }

            foreach ($topic->assignments->sortBy('order') as $assignment) {
                $sub = $userAssignmentSubmissions[$assignment->id] ?? null;
                $xp = (int) ($assignment->xp_points ?? 30);
                $totalXp += $xp;
                if ($sub) {
                    $earnedXp += $xp;
                }
                $rows[] = [
                    'module' => $topic->title,
                    'title' => $assignment->title,
                    'category' => 'Assignment (' . (int) ($assignment->max_score ?? 100) . ' pts)',
                    'score' => $sub && $sub->grade !== null ? $sub->grade . '%' : ($sub ? 'Submitted' : '—'),
                    'status' => $sub ? ($sub->grade !== null ? 'Graded' : 'Submitted') : 'Pending',
                    'xp' => $sub ? $xp : 0,
                ];
            }
        }

        return [
            'rows' => $rows,
            'earned_xp' => $earnedXp,
            'total_xp' => $totalXp,
            'certificate_ready' => $isCompleted || $enrollment->status === Enrollment::STATUS_COMPLETED,
        ];
    }
}

