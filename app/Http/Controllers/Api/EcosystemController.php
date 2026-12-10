<?php

/**
 * OUT SCLMS — Unified Ecosystem API Controller (RustFS HLS, Moodle SSO & Health).
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\TranscodeLessonVideoToHlsJob;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use App\Services\WolinetAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * OUT Sovereign Ecosystem API Controller (OUT RustFS Vault + OUT Moodle OER/LTI Bridge).
 *
 * Exposes internal health verification, signed HLS streaming metadata,
 * HLS transcode status/re-queueing, Moodle OER/activity browser endpoints,
 * signed Moodle SSO launch, and completion write-back hooks.
 *
 * @author Renatus Bernardo
 */
class EcosystemController extends Controller
{
    public function __construct(
        private readonly RustFsMediaService $rustFs,
        private readonly MoodleBridgeService $moodle
    ) {
    }

    /**
     * Unified health summary for Docker / Nginx / operational probes.
     */
    public function health(): JsonResponse
    {
        $rustfsCfg = $this->rustFs->getConfig();
        $moodleCfg = $this->moodle->getConfig();
        $wolinetAi = app(WolinetAiService::class);
        $aiCfg = $wolinetAi->getConfig();

        return response()->json([
            'success' => true,
            'service' => 'lmsout',
            'network_bridge' => 'out-bridge',
            'rustfs' => [
                'enabled' => $rustfsCfg['enabled'],
                'endpoint' => $rustfsCfg['endpoint'],
                'auto_transcode_hls' => $rustfsCfg['auto_transcode_hls'],
                'buckets' => [
                    'media' => $rustfsCfg['media_bucket'],
                    'hls' => $rustfsCfg['hls_bucket'],
                    'moodle' => $rustfsCfg['moodle_bucket'],
                    'backups' => $rustfsCfg['backup_bucket'],
                ],
            ],
            'moodle' => [
                'enabled' => $moodleCfg['enabled'],
                'wwwroot' => $moodleCfg['wwwroot'],
            ],
            'ai_gateway' => [
                'provider' => $aiCfg['provider'],
                'configured' => $wolinetAi->isConfigured(),
                'model' => $wolinetAi->activeModel(),
                'base_url' => $aiCfg['base_url'],
                'rag_enabled' => $aiCfg['knowledge_id'] !== '',
            ],
            'scheduler' => [
                'installment_reminders' => 'daily 08:00',
                'certificate_ready_alerts' => 'hourly',
                'vault_backup_sync' => 'daily 02:30',
            ],
        ]);
    }

    /**
     * Return signed adaptive HLS or sovereign MP4 streaming metadata for an enrolled student.
     */
    public function streamMeta(Request $request, int $courseId, int $lessonId): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $lesson = Lesson::with('topic')->findOrFail($lessonId);
        if ((int) ($lesson->topic->course_id ?? 0) !== $courseId) {
            return response()->json(['success' => false, 'message' => 'Lesson does not belong to this course.'], 403);
        }

        if (! $this->userCanAccessCourse($user, $courseId)) {
            return response()->json(['success' => false, 'message' => 'Enrollment required to stream this lesson.'], 403);
        }

        $descriptor = $this->rustFs->getLessonPlaybackDescriptor($lesson);

        return response()->json([
            'success' => true,
            'lesson_id' => $lesson->id,
            'video_type' => $lesson->video_type,
            'stream' => $descriptor,
        ]);
    }

    /**
     * Inspect live HLS transcode status for a lesson (Instructor/Admin).
     */
    public function hlsStatus(Request $request, Lesson $lesson): JsonResponse
    {
        $user = $request->user();
        $lesson->loadMissing('topic.course');
        $course = $lesson->topic?->course;

        if (! $user || (! $user->isAdmin() && ! ($course && $course->canUserManageCurriculum($user)))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'lesson_id' => $lesson->id,
            'storage_disk' => $lesson->storage_disk,
            'hls_status' => $lesson->hls_status,
            'hls_manifest_path' => $lesson->hls_manifest_path,
            'hls_renditions' => $lesson->hls_renditions ?? [],
            'hls_transcoded_at' => optional($lesson->hls_transcoded_at)->toIso8601String(),
            'hls_error' => $lesson->hls_error,
        ]);
    }

    /**
     * Re-queue adaptive HLS transcoding to OUT RustFS (Instructor/Admin).
     */
    public function retranscodeLesson(Request $request, Lesson $lesson): JsonResponse
    {
        $user = $request->user();
        $lesson->loadMissing('topic.course');
        $course = $lesson->topic?->course;

        if (! $user || (! $user->isAdmin() && ! ($course && $course->canUserManageCurriculum($user)))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if (! $lesson->video_path) {
            return response()->json(['success' => false, 'message' => 'Lesson has no uploaded sovereign video file.'], 422);
        }

        $lesson->update([
            'hls_status' => 'pending',
            'hls_manifest_path' => null,
            'hls_renditions' => null,
            'hls_transcoded_at' => null,
            'hls_error' => null,
        ]);

        try {
            TranscodeLessonVideoToHlsJob::dispatch($lesson->id);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('HLS retranscode dispatch failed', [
                'lesson_id' => $lesson->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'lesson_id' => $lesson->id,
            'hls_status' => 'pending',
            'message' => 'Adaptive HLS transcoding (360p/480p/720p) queued cleanly.',
        ]);
    }

    /**
     * List OUT Moodle courses for attaching OER/SCORM/H5P activities in Course Builder.
     */
    public function moodleCourses(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isInstructor() && ! $user->isAdmin())) {
            return response()->json(['success' => false, 'message' => 'Instructor or Administrator access required.'], 403);
        }

        if (! $this->moodle->isConfiguredAndEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'OUT Moodle Bridge is not enabled yet. Configure it under Admin -> Settings -> Sovereign Vault & Moodle.',
                'courses' => [],
            ]);
        }

        $search = (string) $request->query('search', '');

        return response()->json([
            'success' => true,
            'courses' => $this->moodle->listCourses($search),
        ]);
    }

    /**
     * List sections & activities for a selected OUT Moodle course.
     */
    public function moodleCourseContents(Request $request, int $courseId): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isInstructor() && ! $user->isAdmin())) {
            return response()->json(['success' => false, 'message' => 'Instructor or Administrator access required.'], 403);
        }

        return response()->json([
            'success' => true,
            'course_id' => $courseId,
            'activities' => $this->moodle->getCourseContents($courseId),
        ]);
    }

    /**
     * Dynamic plugin, Site Admin capabilities & Web Service discovery (`local_outsso_get_system_inventory`).
     */
    public function moodleInventory(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isAdmin() && ! $user->isInstructor())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $inventory = $this->moodle->getSystemInventory(true, $request->boolean('refresh'));

        return response()->json(array_merge(['success' => (bool) ($inventory['ok'] ?? false)], $inventory));
    }

    /**
     * List synced H5P libraries and Content Bank assets across Moodle contexts.
     */
    public function moodleContentBank(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isAdmin() && ! $user->isInstructor())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $contextId = (int) $request->query('context_id', 0);

        return response()->json(array_merge(
            ['success' => true],
            $this->moodle->listContentBank($contextId)
        ));
    }

    /**
     * Live Moodle course participants, grades, question counts & report telemetry.
     */
    public function moodleCourseTelemetry(Request $request, int $moodleCourseId): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isAdmin() && ! $user->isInstructor())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $telemetry = $this->moodle->getCourseTelemetry($moodleCourseId);

        return response()->json(array_merge(['success' => (bool) ($telemetry['ok'] ?? false)], $telemetry));
    }

    /**
     * Universal future-proof Moodle Web Service REST proxy for newly installed plugins (Admin only).
     */
    public function callMoodleFunction(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Administrator access required.'], 403);
        }

        $data = $request->validate([
            'wsfunction' => ['required', 'string', 'regex:/^[a-z0-9_]+$/i', 'max:120'],
            'params' => ['nullable', 'array'],
        ]);

        try {
            $result = $this->moodle->callAnyFunction($data['wsfunction'], $data['params'] ?? []);

            return response()->json([
                'success' => true,
                'wsfunction' => $data['wsfunction'],
                'result' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'wsfunction' => $data['wsfunction'],
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Issue a short-lived signed OUT Moodle SSO launch URL for an enrolled student (or staff preview).
     */
    public function moodleLaunch(Request $request, int $courseId, int $lessonId): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $lesson = Lesson::with('topic')->findOrFail($lessonId);
        if ((int) ($lesson->topic->course_id ?? 0) !== $courseId) {
            return response()->json(['success' => false, 'message' => 'Lesson does not belong to this course.'], 403);
        }

        if (! $this->userCanAccessCourse($user, $courseId)) {
            return response()->json(['success' => false, 'message' => 'Enrollment required to launch Moodle activity.'], 403);
        }

        return response()->json([
            'success' => true,
            'launch_url' => $this->moodle->buildSignedSsoLaunchUrl($user, $lesson),
            'interactive_url' => $this->moodle->buildProxiedInteractiveLaunchUrl($user, $lesson),
            'moodle_course_id' => $lesson->moodle_course_id,
            'moodle_cmid' => $lesson->moodle_cmid,
        ]);
    }

    /**
     * Record/sync Moodle SCORM/H5P/OER lab completion from Student Player or Mobile API.
     */
    public function syncMoodleCompletion(Request $request, int $courseId, int $lessonId): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $lesson = Lesson::with('topic')->findOrFail($lessonId);
        if ((int) ($lesson->topic->course_id ?? 0) !== $courseId) {
            return response()->json(['success' => false, 'message' => 'Lesson does not belong to this course.'], 403);
        }

        if (! $this->userCanAccessCourse($user, $courseId)) {
            return response()->json(['success' => false, 'message' => 'Enrollment required.'], 403);
        }

        $data = $request->validate([
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'completed' => ['nullable', 'boolean'],
        ]);

        $progress = $this->moodle->recordMoodleCompletion(
            $user,
            $lesson,
            isset($data['score']) ? (float) $data['score'] : null,
            (bool) ($data['completed'] ?? true)
        );

        // Refresh enrollment progress & trigger certificate clearance if the course is now complete
        $courseCompleted = false;
        try {
            $enrollment = Enrollment::where('user_id', $user->id)
                ->where('course_id', $courseId)
                ->whereIn('status', ['approved', 'completed'])
                ->first();
            if ($enrollment && $progress->is_completed) {
                $totalLessons = Lesson::whereHas('topic', fn ($q) => $q->where('course_id', $courseId))->count();
                $completedLessons = \App\Models\LessonProgress::where('user_id', $user->id)
                    ->where('is_completed', true)
                    ->whereHas('lesson.topic', fn ($q) => $q->where('course_id', $courseId))
                    ->count();
                if ($totalLessons > 0 && $completedLessons >= $totalLessons) {
                    $courseCompleted = true;
                    if ($enrollment->status !== 'completed') {
                        $enrollment->update([
                            'status' => 'completed',
                            'completed_at' => $enrollment->completed_at ?? now(),
                        ]);
                    }
                    \App\Jobs\EvaluateCertificateClearanceJob::dispatch($enrollment->id);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Moodle completion enrollment sync skipped', [
                'course_id' => $courseId,
                'lesson_id' => $lessonId,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'lesson_id' => $lesson->id,
            'is_completed' => $progress->is_completed,
            'course_completed' => $courseCompleted,
            'moodle_score' => $progress->moodle_score,
            'moodle_completed_at' => optional($progress->moodle_completed_at)->toIso8601String(),
        ]);
    }

    /**
     * Signed webhook called by OUT Moodle to push H5P/SCORM/Quiz grades back to OUT SCLMS.
     */
    public function moodleCompletionWebhook(Request $request): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $signature = (string) ($request->header('X-OUT-Moodle-Signature') ?: $request->input('signature', ''));

        if (! $this->moodle->verifyCompletionWebhookSignature($rawBody, $signature)) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook signature.'], 403);
        }

        $data = $request->validate([
            'email' => ['required', 'email'],
            'moodle_course_id' => ['required', 'integer', 'min:1'],
            'moodle_cmid' => ['nullable', 'integer', 'min:1'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'completed' => ['nullable', 'boolean'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Learner email not found in OUT SCLMS.'], 404);
        }

        $lessons = Lesson::where('video_type', 'moodle')
            ->where('moodle_course_id', (int) $data['moodle_course_id'])
            ->when(! empty($data['moodle_cmid']), fn ($q) => $q->where('moodle_cmid', (int) $data['moodle_cmid']))
            ->get();

        $updated = 0;
        foreach ($lessons as $lesson) {
            $this->moodle->recordMoodleCompletion(
                $user,
                $lesson,
                isset($data['score']) ? (float) $data['score'] : null,
                (bool) ($data['completed'] ?? true)
            );
            $updated++;
        }

        return response()->json([
            'success' => true,
            'updated_lessons' => $updated,
        ]);
    }

    /**
     * Unified HMAC-signed internal engine event receiver (`/api/internal/engine/events`)
     * handling lesson completions, quiz attempts, and assignment grading webhooks.
     */
    public function internalEngineWebhook(Request $request): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $signature = (string) ($request->header('X-OUT-Engine-Signature')
            ?: $request->header('X-OUT-Moodle-Signature')
            ?: $request->input('signature', ''));

        if (! $this->moodle->verifyCompletionWebhookSignature($rawBody, $signature)) {
            return response()->json(['success' => false, 'message' => 'Invalid internal webhook signature.'], 403);
        }

        $data = $request->validate([
            'event_type' => ['nullable', 'in:lesson_completed,quiz_submitted,assignment_graded'],
            'email' => ['required', 'email'],
            'moodle_course_id' => ['nullable', 'integer', 'min:1'],
            'moodle_cmid' => ['nullable', 'integer', 'min:1'],
            'quiz_id' => ['nullable', 'integer', 'min:1'],
            'assignment_id' => ['nullable', 'integer', 'min:1'],
            'external_attempt_id' => ['nullable', 'integer', 'min:1'],
            'external_submission_id' => ['nullable', 'integer', 'min:1'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'completed' => ['nullable', 'boolean'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Learner email not found.'], 404);
        }

        $res = $this->moodle->recordInternalEngineEvent($user, $data);

        return response()->json([
            'success' => (bool) ($res['ok'] ?? false),
            'updated' => $res['updated'] ?? [],
        ]);
    }

    private function userCanAccessCourse(User $user, int $courseId): bool
    {
        if ($user->isAdmin() || $user->isInstructor()) {
            return true;
        }

        return Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['approved', 'completed'])
            ->exists();
    }
}
