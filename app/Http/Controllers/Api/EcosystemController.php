<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * OUT Sovereign Ecosystem API Controller (OUT RustFS Vault + OUT Moodle OER/LTI Bridge).
 *
 * Exposes internal health verification, Moodle OER/activity browser endpoints
 * for Course Builder, and signed Moodle SSO launch endpoints for learners.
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

        return response()->json([
            'success' => true,
            'service' => 'lmsout',
            'network_bridge' => 'out-bridge',
            'rustfs' => [
                'enabled' => $rustfsCfg['enabled'],
                'endpoint' => $rustfsCfg['endpoint'],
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

        $isAuthorized = $user->isAdmin() || $user->isInstructor();
        if (! $isAuthorized) {
            $isAuthorized = Enrollment::where('user_id', $user->id)
                ->where('course_id', $courseId)
                ->whereIn('status', ['approved', 'completed'])
                ->exists();
        }

        if (! $isAuthorized) {
            return response()->json(['success' => false, 'message' => 'Enrollment required to launch Moodle activity.'], 403);
        }

        return response()->json([
            'success' => true,
            'launch_url' => $this->moodle->buildSignedSsoLaunchUrl($user, $lesson),
            'moodle_course_id' => $lesson->moodle_course_id,
            'moodle_cmid' => $lesson->moodle_cmid,
        ]);
    }
}
