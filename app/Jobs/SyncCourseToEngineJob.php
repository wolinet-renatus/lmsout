<?php

/**
 * OUT LMS — Silent Background Course Sync Job.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Jobs;

use App\Models\Course;
use App\Services\MoodleBridgeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncCourseToEngineJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public readonly int $courseId)
    {
    }

    public function handle(MoodleBridgeService $engine): void
    {
        $course = Course::find($this->courseId);
        if (! $course) {
            return;
        }

        $res = $engine->syncCourseToEngine($course);
        if (! empty($res['ok'])) {
            $engine->syncCourseStructureToEngine($course->fresh());
        }
    }
}
