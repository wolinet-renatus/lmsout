<?php

/**
 * OUT SCLMS — Certificate Clearance Gate Evaluator Job.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Jobs;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\SrsWorkflowService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EvaluateCertificateClearanceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public readonly int $enrollmentId)
    {
    }

    public function handle(SrsWorkflowService $srs): void
    {
        $enrollment = Enrollment::with(['course.topics', 'user', 'invoice'])->find($this->enrollmentId);
        if (! $enrollment || ! $enrollment->course || ! $enrollment->user) {
            return;
        }

        $course = $enrollment->course;
        $topicIds = $course->topics->pluck('id');
        if ($topicIds->isEmpty()) {
            return;
        }

        $lessonIds = Lesson::whereIn('course_topic_id', $topicIds)->pluck('id');
        $completedLessons = $lessonIds->isNotEmpty()
            ? LessonProgress::where('user_id', $enrollment->user_id)
                ->whereIn('lesson_id', $lessonIds)
                ->where('is_completed', true)
                ->count()
            : 0;

        $lessonsDone = $lessonIds->isEmpty() || $completedLessons >= $lessonIds->count();

        $quizIds = Quiz::whereIn('course_topic_id', $topicIds)->pluck('id');
        $passedQuizIds = $quizIds->isNotEmpty()
            ? QuizAttempt::where('user_id', $enrollment->user_id)
                ->whereIn('quiz_id', $quizIds)
                ->where('passed', true)
                ->pluck('quiz_id')
                ->unique()
            : collect();

        $quizzesDone = $quizIds->isEmpty() || $passedQuizIds->count() >= $quizIds->count();

        $assignmentIds = Assignment::whereIn('course_topic_id', $topicIds)->pluck('id');
        $submittedAssignmentIds = $assignmentIds->isNotEmpty()
            ? AssignmentSubmission::where('user_id', $enrollment->user_id)
                ->whereIn('assignment_id', $assignmentIds)
                ->pluck('assignment_id')
                ->unique()
            : collect();

        $assignmentsDone = $assignmentIds->isEmpty() || $submittedAssignmentIds->count() >= $assignmentIds->count();

        if (! $lessonsDone || ! $quizzesDone || ! $assignmentsDone) {
            return;
        }

        if ($enrollment->isFaceToFaceOrHybrid()) {
            if ($srs->isCertificateEligible($enrollment) && $enrollment->certificate_status !== 'issued') {
                $srs->ensureCertificate($enrollment, null, 'ready');
            }
            return;
        }

        if ($enrollment->certificate_status !== 'issued') {
            $srs->ensureCertificate($enrollment, null, 'issued');
        }
    }
}
