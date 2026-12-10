<?php

/**
 * OUT SCLMS — Silent Learner Engine Enrolment Job.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Jobs;

use App\Models\Course;
use App\Models\User;
use App\Services\MoodleBridgeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EnrolLearnerInEngineJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public readonly int $userId,
        public readonly int $courseId
    ) {
    }

    public function handle(MoodleBridgeService $engine): void
    {
        $user = User::find($this->userId);
        $course = Course::find($this->courseId);
        if (! $user || ! $course) {
            return;
        }

        $engine->enrolLearnerInEngine($user, $course);
    }
}
