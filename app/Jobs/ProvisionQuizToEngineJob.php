<?php

/**
 * OUT SCLMS — Silent Quiz Provisioning Job.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Jobs;

use App\Models\Quiz;
use App\Services\MoodleBridgeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProvisionQuizToEngineJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public readonly int $quizId)
    {
    }

    public function handle(MoodleBridgeService $engine): void
    {
        $quiz = Quiz::find($this->quizId);
        if (! $quiz) {
            return;
        }

        $engine->provisionQuizToEngine($quiz);
    }
}
