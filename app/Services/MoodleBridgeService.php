<?php

/**
 * OUT LMS — OUT Moodle REST & Signed HMAC-SHA256 SSO Bridge Service.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Services;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * OUT Moodle OER, SCORM/H5P & LTI 1.3 Bridge Service.
 *
 * Connects LMSOUT with the containerized OUT-branded Moodle instance over the
 * internal out-bridge Docker network while issuing browser-safe signed SSO
 * launch URLs targeting the public Moodle origin.
 *
 * @author Renatus Bernardo
 */
class MoodleBridgeService
{
    public function __construct(
        private readonly SettingsRepository $settings
    ) {
    }

    /**
     * Resolve merged runtime settings (DB overrides first, then config/env).
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $defaults = config('out_ecosystem.moodle', []);
        $saved = [];

        try {
            $saved = $this->settings->forGroup('moodle');
        } catch (Throwable) {
            // Ignore during early boot
        }

        return [
            'enabled' => (bool) ($saved['moodle_enabled'] ?? ($defaults['enabled'] ?? false)),
            'wwwroot' => rtrim((string) ($saved['moodle_wwwroot'] ?? ($defaults['wwwroot'] ?? 'http://moodle.localhost:8080')), '/'),
            'internal_url' => rtrim((string) ($saved['moodle_internal_url'] ?? ($defaults['internal_url'] ?? 'http://out-edge')), '/'),
            'ws_token' => (string) ($saved['moodle_ws_token'] ?? ($defaults['ws_token'] ?? '')),
            'shared_secret' => (string) ($saved['moodle_shared_secret'] ?? ($defaults['shared_secret'] ?? '')),
            'lti_client_id' => (string) ($saved['moodle_lti_client_id'] ?? ($defaults['lti_client_id'] ?? 'lmsout-lti-client')),
            'lti_key_id' => (string) ($saved['moodle_lti_key_id'] ?? ($defaults['lti_key_id'] ?? 'lmsout-lti-key-1')),
            'sso_ttl_seconds' => (int) ($defaults['sso_ttl_seconds'] ?? 300),
        ];
    }

    public function isConfiguredAndEnabled(): bool
    {
        $cfg = $this->getConfig();

        return $cfg['enabled'] && $cfg['wwwroot'] !== '';
    }

    /**
     * Call Moodle Web Services REST API over the internal Docker bridge.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function callWebService(string $function, array $params = []): array
    {
        $cfg = $this->getConfig();
        if ($cfg['ws_token'] === '') {
            throw new \RuntimeException('Moodle Web Service token is not configured.');
        }

        $baseInternal = $cfg['internal_url'] !== '' ? $cfg['internal_url'] : $cfg['wwwroot'];
        $publicHost = parse_url($cfg['wwwroot'], PHP_URL_HOST) ?: 'moodle.localhost';

        $response = Http::timeout(8)
            ->withHeaders(['Host' => $publicHost])
            ->asForm()
            ->post($baseInternal . '/webservice/rest/server.php', array_merge([
                'wstoken' => $cfg['ws_token'],
                'wsfunction' => $function,
                'moodlewsrestformat' => 'json',
            ], $params));

        if (! $response->successful()) {
            throw new \RuntimeException("Moodle WS HTTP {$response->status()}: {$response->body()}");
        }

        $payload = $response->json();
        if (is_array($payload) && isset($payload['exception'])) {
            throw new \RuntimeException(($payload['message'] ?? $payload['exception']) . ' (' . ($payload['errorcode'] ?? 'ws_error') . ')');
        }

        return is_array($payload) ? $payload : [];
    }

    /**
     * Check internal connectivity and Moodle Web Services site metadata.
     *
     * @return array<string, mixed>
     */
    public function testConnection(): array
    {
        $cfg = $this->getConfig();
        $result = [
            'ok' => false,
            'wwwroot' => $cfg['wwwroot'],
            'internal_url' => $cfg['internal_url'],
            'site_name' => null,
            'release' => null,
            'message' => '',
        ];

        try {
            if ($cfg['ws_token'] !== '') {
                $info = $this->callWebService('core_webservice_get_site_info');
                $result['ok'] = ! empty($info['sitename']);
                $result['site_name'] = $info['sitename'] ?? null;
                $result['release'] = $info['release'] ?? null;
                $result['username'] = $info['username'] ?? null;
                $result['message'] = 'Connected to OUT Moodle Web Services (' . ($result['site_name'] ?? 'OK') . ').';

                return $result;
            }

            // Fallback HTTP reachability check even before token provisioning (follow internal host only)
            $baseInternal = $cfg['internal_url'] !== '' ? $cfg['internal_url'] : $cfg['wwwroot'];
            $publicHost = parse_url($cfg['wwwroot'], PHP_URL_HOST) ?: 'moodle.localhost';
            $publicPort = parse_url($cfg['wwwroot'], PHP_URL_PORT);
            $hostHeader = $publicPort ? "{$publicHost}:{$publicPort}" : $publicHost;
            $probe = Http::timeout(6)
                ->withOptions(['allow_redirects' => false])
                ->withHeaders(['Host' => $hostHeader])
                ->get($baseInternal . '/login/index.php');
            $result['ok'] = $probe->status() >= 200 && $probe->status() < 400;
            $result['http_status'] = $probe->status();
            $result['message'] = $result['ok']
                ? 'OUT Moodle HTTP endpoint reachable over Docker bridge (add Web Service token to unlock catalog sync).'
                : 'OUT Moodle endpoint returned HTTP ' . $probe->status();
        } catch (Throwable $e) {
            $result['message'] = $e->getMessage();
        }

        return $result;
    }

    /**
     * Fetch Moodle courses available for OER/LTI linking in Course Builder.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listCourses(string $search = ''): array
    {
        if (! $this->isConfiguredAndEnabled()) {
            return [];
        }

        try {
            $raw = $this->callWebService('core_course_get_courses');
            $needle = mb_strtolower(trim($search));

            return collect($raw)
                ->filter(fn ($c) => is_array($c) && ($c['id'] ?? 0) > 1)
                ->filter(function ($c) use ($needle): bool {
                    if ($needle === '') {
                        return true;
                    }
                    $haystack = mb_strtolower(($c['fullname'] ?? '') . ' ' . ($c['shortname'] ?? ''));

                    return str_contains($haystack, $needle);
                })
                ->map(fn ($c) => [
                    'id' => (int) $c['id'],
                    'shortname' => (string) ($c['shortname'] ?? ''),
                    'fullname' => (string) ($c['fullname'] ?? 'Course #' . $c['id']),
                    'summary' => strip_tags((string) ($c['summary'] ?? '')),
                ])
                ->values()
                ->take(100)
                ->all();
        } catch (Throwable $e) {
            Log::warning('Moodle listCourses failed', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Fetch sections & modules (SCORM/H5P/Quiz/Resource) for a Moodle course.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCourseContents(int $moodleCourseId): array
    {
        if (! $this->isConfiguredAndEnabled() || $moodleCourseId <= 0) {
            return [];
        }

        try {
            $sections = $this->callWebService('core_course_get_contents', [
                'courseid' => $moodleCourseId,
            ]);

            $activities = [];
            foreach ($sections as $section) {
                $sectionName = (string) ($section['name'] ?? 'Section');
                foreach (($section['modules'] ?? []) as $mod) {
                    $activities[] = [
                        'cmid' => (int) ($mod['id'] ?? 0),
                        'course_id' => $moodleCourseId,
                        'section' => $sectionName,
                        'name' => (string) ($mod['name'] ?? 'Activity'),
                        'modname' => (string) ($mod['modname'] ?? 'resource'),
                        'modplural' => (string) ($mod['modplural'] ?? 'Resources'),
                        'url' => (string) ($mod['url'] ?? ''),
                    ];
                }
            }

            return $activities;
        } catch (Throwable $e) {
            Log::warning('Moodle getCourseContents failed', ['course_id' => $moodleCourseId, 'error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Build a signed HMAC-SHA256 SSO launch URL to OUT Moodle /local/outsso/launch.php.
     */
    public function buildSignedSsoLaunchUrl(User $user, Lesson $lesson): string
    {
        $cfg = $this->getConfig();
        $fallback = $lesson->moodle_launch_url ?: ($cfg['wwwroot'] . '/course/view.php?id=' . (int) $lesson->moodle_course_id);

        if ($cfg['shared_secret'] === '') {
            return $fallback;
        }

        $payload = [
            'email' => $user->email,
            'firstname' => explode(' ', trim($user->name))[0] ?: 'Learner',
            'lastname' => trim(substr($user->name, strlen(explode(' ', trim($user->name))[0]))) ?: 'OUT',
            'role' => $user->role ?: 'student',
            'courseid' => (int) ($lesson->moodle_course_id ?? 0),
            'cmid' => (int) ($lesson->moodle_cmid ?? 0),
            'redirect' => $lesson->moodle_launch_url ?: '',
            'exp' => time() + max(60, (int) $cfg['sso_ttl_seconds']),
        ];

        $encoded = rtrim(strtr(base64_encode((string) json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, $cfg['shared_secret']);

        return $cfg['wwwroot'] . '/local/outsso/launch.php?token=' . urlencode($encoded) . '&sig=' . urlencode($sig);
    }

    /**
     * Verify HMAC-SHA256 webhook signature coming from OUT Moodle completion hook.
     */
    public function verifyCompletionWebhookSignature(string $rawPayload, string $signature): bool
    {
        $cfg = $this->getConfig();
        if ($cfg['shared_secret'] === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawPayload, $cfg['shared_secret']);

        return hash_equals($expected, $signature);
    }

    /**
     * Record Moodle SCORM/H5P/Quiz completion & score into LMSOUT LessonProgress.
     */
    public function recordMoodleCompletion(
        User $user,
        Lesson $lesson,
        ?float $score = null,
        bool $completed = true
    ): \App\Models\LessonProgress {
        $lesson->loadMissing('topic');
        $courseId = (int) ($lesson->topic->course_id ?? 0);

        $enrollment = $courseId > 0
            ? \App\Models\Enrollment::where('user_id', $user->id)
                ->where('course_id', $courseId)
                ->whereIn('status', ['approved', 'completed'])
                ->latest('id')
                ->first()
            : null;

        $progress = \App\Models\LessonProgress::firstOrNew([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
        ]);

        $progress->enrollment_id = $progress->enrollment_id ?: $enrollment?->id;
        $progress->last_accessed_at = now();
        if ($score !== null) {
            $progress->moodle_score = round($score, 2);
        }

        if ($completed) {
            $progress->is_completed = true;
            $progress->progress_percentage = 100;
            $progress->completed_at = $progress->completed_at ?: now();
            $progress->moodle_completed_at = now();
        } elseif (! $progress->exists) {
            $progress->is_completed = false;
            $progress->progress_percentage = $score !== null ? min(99, max(10, (int) round($score))) : 25;
        }

        $progress->save();

        return $progress->fresh();
    }
}
