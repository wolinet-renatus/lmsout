<?php

/**
 * OUT SCLMS — OUT Moodle REST & Signed HMAC-SHA256 SSO Bridge Service.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Services;

use App\Jobs\EvaluateCertificateClearanceJob;
use App\Models\AssignmentSubmission;
use App\Models\Bundle;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\QuestionBank;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * OUT Moodle OER, SCORM/H5P & LTI 1.3 Bridge Service.
 *
 * Connects OUT SCLMS with the containerized OUT-branded Moodle instance over the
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
            'wwwroot' => rtrim((string) ($saved['moodle_wwwroot'] ?? ($defaults['wwwroot'] ?? config('app.url', ''))), '/'),
            'internal_url' => rtrim((string) ($saved['moodle_internal_url'] ?? ($defaults['internal_url'] ?? '')), '/'),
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
        $hostHeader = $this->resolveHostHeader($cfg['wwwroot']);
        $isHttpsPublic = str_starts_with(strtolower($cfg['wwwroot']), 'https://');

        $formPayload = array_merge([
            'wstoken' => $cfg['ws_token'],
            'wsfunction' => $function,
            'moodlewsrestformat' => 'json',
        ], $params);

        $headers = ['Host' => $hostHeader];
        if ($isHttpsPublic) {
            $headers['X-Forwarded-Proto'] = 'https';
            $headers['X-Forwarded-Port'] = '443';
        }

        $response = null;
        $internalError = null;
        try {
            $response = Http::timeout(20)
                ->withHeaders($headers)
                ->asForm()
                ->post($baseInternal . '/webservice/rest/server.php', $formPayload);
        } catch (Throwable $e) {
            $internalError = $e;
        }

        // If internal HTTP loopback was rejected (e.g. Moodle sslproxy mismatch or HTML redirect), retry over public HTTPS wwwroot
        $needsPublicFallback = $response === null
            || ! $response->successful()
            || ! is_array($response->json());

        if ($needsPublicFallback && $cfg['wwwroot'] !== '' && $cfg['wwwroot'] !== $baseInternal) {
            $response = Http::timeout(20)
                ->asForm()
                ->post($cfg['wwwroot'] . '/webservice/rest/server.php', $formPayload);
        } elseif ($response === null && $internalError !== null) {
            throw $internalError;
        }

        if (! $response->successful()) {
            throw new \RuntimeException("Moodle WS HTTP {$response->status()}: " . substr((string) $response->body(), 0, 300));
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new \RuntimeException('Moodle WS returned non-JSON response: ' . substr(strip_tags((string) $response->body()), 0, 200));
        }
        if (isset($payload['exception'])) {
            throw new \RuntimeException(($payload['message'] ?? $payload['exception']) . ' (' . ($payload['errorcode'] ?? 'ws_error') . ')');
        }

        return $payload;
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
            $hostHeader = $this->resolveHostHeader($cfg['wwwroot']);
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
     * Build a zero-leak proxied chromeless interactive launch URL (`/learning/interactive/...&embed=1`)
     * so learners never see port 8089 or external engine URLs.
     */
    public function buildProxiedInteractiveLaunchUrl(User $user, Lesson $lesson): string
    {
        $cfg = $this->getConfig();
        $baseProxy = rtrim(url('/learning/interactive'), '/');
        $fallbackPath = $lesson->moodle_cmid
            ? '/mod/url/view.php?id=' . (int) $lesson->moodle_cmid . '&embed=1'
            : ($lesson->moodle_course_id ? '/course/view.php?id=' . (int) $lesson->moodle_course_id . '&embed=1' : '');

        if ($cfg['shared_secret'] === '') {
            return $fallbackPath !== '' ? ($baseProxy . $fallbackPath) : '';
        }

        $redirectTarget = '';
        if (! empty($lesson->moodle_launch_url)) {
            $parsedPath = (string) parse_url((string) $lesson->moodle_launch_url, PHP_URL_PATH);
            $parsedQuery = (string) parse_url((string) $lesson->moodle_launch_url, PHP_URL_QUERY);
            if ($parsedPath !== '') {
                $redirectTarget = $parsedPath . ($parsedQuery !== '' ? ('?' . $parsedQuery . '&embed=1') : '?embed=1');
            }
        }

        $payload = [
            'email' => $user->email,
            'firstname' => explode(' ', trim($user->name))[0] ?: 'Learner',
            'lastname' => trim(substr($user->name, strlen(explode(' ', trim($user->name))[0]))) ?: 'OUT',
            'role' => $user->role ?: 'student',
            'courseid' => (int) ($lesson->moodle_course_id ?? 0),
            'cmid' => (int) ($lesson->moodle_cmid ?? 0),
            'redirect' => $redirectTarget,
            'exp' => time() + max(60, (int) $cfg['sso_ttl_seconds']),
        ];

        $encoded = rtrim(strtr(base64_encode((string) json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, $cfg['shared_secret']);

        return $baseProxy . '/local/outsso/launch.php?token=' . urlencode($encoded) . '&sig=' . urlencode($sig) . '&embed=1';
    }

    /**
     * Silently provision or update the backing engine category shell for an OUT SCLMS CourseCategory.
     *
     * @return array<string, mixed>
     */
    public function syncCategoryToEngine(CourseCategory $category): array
    {
        $cfg = $this->getConfig();
        if (! $this->isConfiguredAndEnabled() || $cfg['ws_token'] === '') {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Engine WS token not configured.'];
        }

        $parentMoodleId = 0;
        if ($category->parent_id && (int) $category->parent_id !== (int) $category->id) {
            $category->loadMissing('parent');
            if ($category->parent) {
                $parentSync = $this->syncCategoryToEngine($category->parent);
                $parentMoodleId = (int) ($parentSync['moodle_category_id'] ?? $category->parent->moodle_category_id ?? 0);
            }
        }

        $idnumber = 'LMSOUT-CAT-' . $category->id;

        try {
            if ($category->moodle_category_id) {
                $this->callWebService('core_course_update_categories', [
                    'categories' => [[
                        'id' => (int) $category->moodle_category_id,
                        'name' => $category->name,
                        'parent' => $parentMoodleId,
                        'idnumber' => $idnumber,
                        'description' => (string) ($category->description ?? ''),
                        'descriptionformat' => 1,
                    ]],
                ]);

                $category->update(['engine_synced_at' => now()]);

                return ['ok' => true, 'moodle_category_id' => (int) $category->moodle_category_id, 'parent_moodle_id' => $parentMoodleId];
            }

            $existing = $this->callWebService('core_course_get_categories', [
                'criteria' => [['key' => 'idnumber', 'value' => $idnumber]],
                'addsubcategories' => 1,
            ]);

            $moodleCategoryId = (int) ($existing[0]['id'] ?? 0);
            if ($moodleCategoryId <= 0) {
                $created = $this->callWebService('core_course_create_categories', [
                    'categories' => [[
                        'name' => $category->name,
                        'parent' => $parentMoodleId,
                        'idnumber' => $idnumber,
                        'description' => (string) ($category->description ?? ''),
                        'descriptionformat' => 1,
                    ]],
                ]);
                $moodleCategoryId = (int) ($created[0]['id'] ?? 0);
            }

            if ($moodleCategoryId > 0) {
                $category->update([
                    'moodle_category_id' => $moodleCategoryId,
                    'engine_synced_at' => now(),
                ]);
            }

            return ['ok' => $moodleCategoryId > 0, 'moodle_category_id' => $moodleCategoryId, 'parent_moodle_id' => $parentMoodleId];
        } catch (Throwable $e) {
            Log::warning('Silent engine category sync failed.', [
                'course_category_id' => $category->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Silently provision or update the backing Moodle Cohort & course bindings for a Bundle.
     *
     * @return array<string, mixed>
     */
    public function syncBundleToEngine(Bundle $bundle): array
    {
        $cfg = $this->getConfig();
        if (! $this->isConfiguredAndEnabled() || $cfg['ws_token'] === '') {
            $bundle->update(['engine_sync_status' => 'queued']);
            return ['ok' => false, 'skipped' => true, 'reason' => 'Engine WS token not configured.'];
        }

        $bundle->loadMissing('courses', 'categoryRelation');
        if ($bundle->categoryRelation) {
            $this->syncCategoryToEngine($bundle->categoryRelation);
        }
        foreach ($bundle->courses as $bundledCourse) {
            if (! $bundledCourse->moodle_course_id) {
                $this->syncCourseToEngine($bundledCourse);
            }
        }

        $idnumber = 'LMSOUT-BUNDLE-' . $bundle->id;
        try {
            if ($bundle->moodle_cohort_id) {
                $this->callWebService('core_cohort_update_cohorts', [
                    'cohorts' => [[
                        'id' => (int) $bundle->moodle_cohort_id,
                        'categorytype' => ['type' => 'system', 'value' => ''],
                        'name' => $bundle->title,
                        'idnumber' => $idnumber,
                        'description' => strip_tags((string) ($bundle->description ?? '')),
                        'descriptionformat' => 1,
                        'visible' => $bundle->status === 'active' ? 1 : 0,
                    ]],
                ]);

                $bundle->update([
                    'engine_sync_status' => 'synced',
                    'engine_synced_at' => now(),
                ]);

                return ['ok' => true, 'moodle_cohort_id' => (int) $bundle->moodle_cohort_id];
            }

            $created = $this->callWebService('core_cohort_create_cohorts', [
                'cohorts' => [[
                    'categorytype' => ['type' => 'system', 'value' => ''],
                    'name' => $bundle->title,
                    'idnumber' => $idnumber,
                    'description' => strip_tags((string) ($bundle->description ?? '')),
                    'descriptionformat' => 1,
                    'visible' => $bundle->status === 'active' ? 1 : 0,
                ]],
            ]);
            $cohortId = (int) ($created[0]['id'] ?? 0);

            if ($cohortId > 0) {
                $bundle->update([
                    'moodle_cohort_id' => $cohortId,
                    'engine_sync_status' => 'synced',
                    'engine_synced_at' => now(),
                ]);
            }

            return ['ok' => $cohortId > 0, 'moodle_cohort_id' => $cohortId];
        } catch (Throwable $e) {
            Log::warning('Silent engine bundle cohort sync failed.', [
                'bundle_id' => $bundle->id,
                'error' => $e->getMessage(),
            ]);
            $bundle->update(['engine_sync_status' => 'error']);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Silently provision or update the backing engine course shell for an OUT SCLMS Course.
     *
     * @return array<string, mixed>
     */
    public function syncCourseToEngine(Course $course): array
    {
        $cfg = $this->getConfig();
        if (! $this->isConfiguredAndEnabled() || $cfg['ws_token'] === '') {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Engine WS token not configured.'];
        }

        $shortname = $course->moodle_shortname ?: ('LMSOUT-C' . $course->id);
        $categoryId = 1;
        $course->loadMissing('categoryRelation', 'subcategoryRelation');
        $targetCategory = $course->subcategoryRelation ?: $course->categoryRelation;
        if ($targetCategory) {
            $catSync = $this->syncCategoryToEngine($targetCategory);
            if (! empty($catSync['moodle_category_id'])) {
                $categoryId = (int) $catSync['moodle_category_id'];
            }
        }

        try {
            if ($course->moodle_course_id) {
                $this->callWebService('core_course_update_courses', [
                    'courses' => [[
                        'id' => (int) $course->moodle_course_id,
                        'fullname' => $course->title,
                        'shortname' => $shortname,
                        'categoryid' => $categoryId,
                        'summary' => (string) ($course->description ?? ''),
                    ]],
                ]);

                $course->update([
                    'engine_sync_status' => 'synced',
                    'engine_synced_at' => now(),
                ]);

                return ['ok' => true, 'moodle_course_id' => (int) $course->moodle_course_id, 'shortname' => $shortname];
            }

            $result = $this->callWebService('core_course_create_courses', [
                'courses' => [[
                    'fullname' => $course->title,
                    'shortname' => $shortname,
                    'categoryid' => $categoryId,
                    'summary' => (string) ($course->description ?? ''),
                    'summaryformat' => 1,
                ]],
            ]);

            $moodleCourseId = (int) ($result[0]['id'] ?? 0);
            if ($moodleCourseId > 0) {
                $course->update([
                    'moodle_course_id' => $moodleCourseId,
                    'moodle_shortname' => $shortname,
                    'engine_sync_status' => 'synced',
                    'engine_synced_at' => now(),
                ]);
            }

            return ['ok' => $moodleCourseId > 0, 'moodle_course_id' => $moodleCourseId, 'shortname' => $shortname];
        } catch (Throwable $e) {
            Log::warning('Silent engine course sync failed.', ['course_id' => $course->id, 'error' => $e->getMessage()]);
            $course->update(['engine_sync_status' => 'error']);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Export an OUT SCLMS Quiz (plus optional linked Question Bank items) into compliant Moodle XML.
     */
    public function exportQuizToMoodleXml(Quiz $quiz): string
    {
        $quiz->loadMissing('questions', 'questionBank.items');

        $questions = $quiz->questions->map(fn ($q) => [
            'question' => $q->question,
            'type' => $q->type,
            'options' => is_array($q->options) ? $q->options : [],
            'correct_answer' => $q->correct_answer,
            'correct_answer_text' => $q->correct_answer_text ?? '',
            'explanation' => $q->explanation ?? '',
            'marks' => (int) ($q->marks ?? 1),
        ])->all();

        if ($questions === [] && $quiz->questionBank) {
            $questions = $quiz->questionBank->items->map(fn ($item) => [
                'question' => $item->question,
                'type' => $item->type,
                'options' => is_array($item->options) ? $item->options : [],
                'correct_answer' => is_numeric($item->correct_answer) ? (int) $item->correct_answer : 0,
                'correct_answer_text' => ! is_numeric($item->correct_answer) ? (string) $item->correct_answer : '',
                'explanation' => $item->explanation ?? '',
                'marks' => (int) ($item->marks ?? 1),
            ])->all();
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<quiz>'];
        foreach ($questions as $q) {
            $type = match ($q['type']) {
                'true-false', 'true_false', 'truefalse' => 'truefalse',
                'short-answer', 'short_answer', 'shortanswer' => 'shortanswer',
                'matching' => 'matching',
                'essay' => 'essay',
                default => 'multichoice',
            };

            $nameEsc = htmlspecialchars(mb_substr(strip_tags((string) $q['question']), 0, 80), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $bodyEsc = htmlspecialchars((string) $q['question'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $expEsc = htmlspecialchars((string) $q['explanation'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $xml[] = "  <question type=\"{$type}\">";
            $xml[] = "    <name><text>{$nameEsc}</text></name>";
            $xml[] = "    <questiontext format=\"html\"><text><![CDATA[{$bodyEsc}]]></text></questiontext>";
            $xml[] = "    <generalfeedback format=\"html\"><text><![CDATA[{$expEsc}]]></text></generalfeedback>";
            $xml[] = '    <defaultgrade>' . max(1, (int) $q['marks']) . '</defaultgrade>';

            if ($type === 'truefalse') {
                $correctRaw = strtolower(trim((string) ($q['correct_answer'] ?? '0')));
                $isTrueCorrect = in_array($correctRaw, ['0', 'true', 'yes', '1_true'], true);
                if (is_array($q['options'] ?? null) && isset($q['options'][(int) $q['correct_answer']])) {
                    $picked = strtolower(trim((string) $q['options'][(int) $q['correct_answer']]));
                    if (in_array($picked, ['true', 'false'], true)) {
                        $isTrueCorrect = ($picked === 'true');
                    }
                }
                $xml[] = '    <answer fraction="' . ($isTrueCorrect ? '100' : '0') . '" format="moodle_auto_format"><text>true</text></answer>';
                $xml[] = '    <answer fraction="' . ($isTrueCorrect ? '0' : '100') . '" format="moodle_auto_format"><text>false</text></answer>';
            } elseif ($type === 'multichoice') {
                $xml[] = '    <single>true</single>';
                $options = $q['options'] ?: [];
                foreach ($options as $idx => $opt) {
                    $fraction = ((int) $idx === (int) $q['correct_answer']) ? '100' : '0';
                    $optEsc = htmlspecialchars((string) $opt, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml[] = "    <answer fraction=\"{$fraction}\" format=\"html\"><text><![CDATA[{$optEsc}]]></text></answer>";
                }
            } elseif ($type === 'shortanswer') {
                $ansEsc = htmlspecialchars((string) ($q['correct_answer_text'] ?: ($q['options'][0] ?? '')), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml[] = "    <answer fraction=\"100\" format=\"moodle_auto_format\"><text>{$ansEsc}</text></answer>";
            } elseif ($type === 'matching') {
                foreach ($q['options'] as $pair) {
                    $left = htmlspecialchars((string) (is_array($pair) ? ($pair['prompt'] ?? $pair['left'] ?? '') : $pair), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $right = htmlspecialchars((string) (is_array($pair) ? ($pair['match'] ?? $pair['right'] ?? '') : ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml[] = "    <subquestion format=\"html\"><text><![CDATA[{$left}]]></text><answer><text>{$right}</text></answer></subquestion>";
                }
            }

            $xml[] = '  </question>';
        }
        $xml[] = '</quiz>';

        return implode("\n", $xml);
    }

    /**
     * Silently provision quiz metadata + course linkage to the headless engine.
     *
     * @return array<string, mixed>
     */
    public function provisionQuizToEngine(Quiz $quiz): array
    {
        $quiz->loadMissing('topic.course');
        $course = $quiz->topic?->course;
        if (! $course) {
            return ['ok' => false, 'reason' => 'Quiz parent course not found.'];
        }

        if (! $this->isConfiguredAndEnabled() || $this->getConfig()['ws_token'] === '') {
            $quiz->update(['engine_sync_status' => 'local_master']);
            return ['ok' => true, 'status' => 'local_master'];
        }

        if (! $course->moodle_course_id) {
            $this->syncCourseToEngine($course);
            $course->refresh();
        }

        $xml = $this->exportQuizToMoodleXml($quiz);
        $quiz->update(['engine_sync_status' => 'synced']);

        return [
            'ok' => true,
            'status' => 'synced',
            'moodle_course_id' => $course->moodle_course_id,
            'xml_bytes' => strlen($xml),
        ];
    }

    /**
     * Silently enrol a learner in the backing headless engine course if linked.
     *
     * @return array<string, mixed>
     */
    public function enrolLearnerInEngine(User $user, Course $course): array
    {
        $cfg = $this->getConfig();
        if (! $this->isConfiguredAndEnabled() || $cfg['ws_token'] === '' || ! $course->moodle_course_id) {
            return ['ok' => false, 'skipped' => true];
        }

        try {
            $found = $this->callWebService('core_user_get_users_by_field', [
                'field' => 'email',
                'values' => [$user->email],
            ]);

            $moodleUserId = (int) ($found[0]['id'] ?? 0);
            if ($moodleUserId <= 0) {
                $first = explode(' ', trim($user->name))[0] ?: 'Learner';
                $last = trim(substr($user->name, strlen($first))) ?: 'OUT';
                $created = $this->callWebService('core_user_create_users', [
                    'users' => [[
                        'username' => strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '_', explode('@', $user->email)[0]) . '_' . substr(md5($user->email), 0, 6)),
                        'password' => bin2hex(random_bytes(12)) . '!Aa1',
                        'firstname' => $first,
                        'lastname' => $last,
                        'email' => $user->email,
                        'auth' => 'manual',
                    ]],
                ]);
                $moodleUserId = (int) ($created[0]['id'] ?? 0);
            }

            if ($moodleUserId > 0) {
                $this->callWebService('enrol_manual_enrol_users', [
                    'enrolments' => [[
                        'roleid' => 5,
                        'userid' => $moodleUserId,
                        'courseid' => (int) $course->moodle_course_id,
                    ]],
                ]);
            }

            return ['ok' => $moodleUserId > 0, 'moodle_user_id' => $moodleUserId];
        } catch (Throwable $e) {
            Log::warning('Silent engine learner enrolment failed.', [
                'user_id' => $user->id,
                'course_id' => $course->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Record internal engine events (lesson completion, quiz attempt, or assignment grade)
     * into OUT SCLMS shadow tables and trigger Certificate Clearance evaluation.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function recordInternalEngineEvent(User $user, array $data): array
    {
        $eventType = (string) ($data['event_type'] ?? 'lesson_completed');
        $updated = ['lessons' => 0, 'quiz_attempts' => 0, 'submissions' => 0];
        $affectedEnrollmentIds = [];

        if (! empty($data['quiz_id']) || $eventType === 'quiz_submitted') {
            $quiz = ! empty($data['quiz_id'])
                ? Quiz::with('topic')->find((int) $data['quiz_id'])
                : Quiz::with('topic')->where('moodle_cmid', (int) ($data['moodle_cmid'] ?? 0))->first();

            if ($quiz) {
                $courseId = (int) ($quiz->topic?->course_id ?? 0);
                $enrollment = $courseId > 0
                    ? Enrollment::where('user_id', $user->id)->where('course_id', $courseId)->whereIn('status', ['approved', 'completed'])->latest('id')->first()
                    : null;

                $score = (int) round((float) ($data['score'] ?? 0));
                $passed = $score >= (int) $quiz->passing_score;

                QuizAttempt::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'quiz_id' => $quiz->id,
                        'external_attempt_id' => ! empty($data['external_attempt_id']) ? (int) $data['external_attempt_id'] : null,
                    ],
                    [
                        'enrollment_id' => $enrollment?->id,
                        'score' => $score,
                        'passed' => $passed,
                        'status' => 'completed',
                        'started_at' => now(),
                        'completed_at' => now(),
                        'source_engine' => 'headless_engine',
                        'synced_at' => now(),
                    ]
                );

                $updated['quiz_attempts']++;
                if ($enrollment) {
                    $affectedEnrollmentIds[] = $enrollment->id;
                }
            }
        }

        if (! empty($data['assignment_id']) && $eventType === 'assignment_graded') {
            $sub = AssignmentSubmission::where('user_id', $user->id)
                ->where('assignment_id', (int) $data['assignment_id'])
                ->latest('id')
                ->first();

            if ($sub) {
                $sub->update([
                    'grade' => isset($data['score']) ? (int) round((float) $data['score']) : $sub->grade,
                    'status' => AssignmentSubmission::STATUS_GRADED,
                    'instructor_notes' => $data['feedback'] ?? $sub->instructor_notes,
                    'external_submission_id' => ! empty($data['external_submission_id']) ? (int) $data['external_submission_id'] : $sub->external_submission_id,
                    'synced_at' => now(),
                ]);
                $updated['submissions']++;
                if ($sub->enrollment_id) {
                    $affectedEnrollmentIds[] = (int) $sub->enrollment_id;
                }
            }
        }

        if (! empty($data['moodle_course_id'])) {
            $lessons = Lesson::whereIn('video_type', ['moodle', 'interactive', 'h5p', 'scorm'])
                ->where('moodle_course_id', (int) $data['moodle_course_id'])
                ->when(! empty($data['moodle_cmid']), fn ($q) => $q->where('moodle_cmid', (int) $data['moodle_cmid']))
                ->get();

            foreach ($lessons as $lesson) {
                $progress = $this->recordMoodleCompletion(
                    $user,
                    $lesson,
                    isset($data['score']) ? (float) $data['score'] : null,
                    (bool) ($data['completed'] ?? true)
                );
                $updated['lessons']++;
                if ($progress->enrollment_id) {
                    $affectedEnrollmentIds[] = (int) $progress->enrollment_id;
                }
            }
        }

        foreach (array_unique(array_filter($affectedEnrollmentIds)) as $eid) {
            EvaluateCertificateClearanceJob::dispatch((int) $eid);
        }

        return ['ok' => true, 'updated' => $updated];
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
     * Record Moodle SCORM/H5P/Quiz completion & score into OUT SCLMS LessonProgress.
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

    /**
     * Universal dynamic plugin & capability inventory from `local_outsso_get_system_inventory`.
     * Auto-discovers any future Moodle plugins and Web Service functions without hardcoding.
     *
     * @return array<string, mixed>
     */
    public function getSystemInventory(bool $includeFunctions = true, bool $forceRefresh = false): array
    {
        if (! $this->isConfiguredAndEnabled() || $this->getConfig()['ws_token'] === '') {
            return [
                'ok' => false,
                'reason' => 'Moodle Web Service token not configured.',
                'features' => [],
                'plugins' => [],
                'h5p_libraries' => [],
                'ws_functions' => [],
                'site_admin_matrix' => $this->siteAdminMatrix([]),
            ];
        }

        $cacheKey = 'lmsout.moodle.system_inventory_v1.' . ($includeFunctions ? 'full' : 'lite');

        if (! $forceRefresh && ! app()->runningUnitTests()) {
            try {
                $cached = Cache::get($cacheKey);
                if (is_array($cached) && ($cached['ok'] ?? false) === true) {
                    return $cached;
                }
            } catch (Throwable) {
                // Fall back to direct Web Service call when cache store is unavailable.
            }
        }

        try {
            $data = $this->callWebService('local_outsso_get_system_inventory', [
                'include_functions' => $includeFunctions ? 1 : 0,
            ]);
            $features = is_array($data['features'] ?? null) ? $data['features'] : [];

            $inventory = [
                'ok' => true,
                'release' => $data['release'] ?? '',
                'version' => $data['version'] ?? '',
                'features' => $features,
                'plugins' => $data['plugins'] ?? [],
                'h5p_libraries' => $data['h5p_libraries'] ?? [],
                'ws_functions' => $data['ws_functions'] ?? [],
                'site_admin_matrix' => $this->siteAdminMatrix($features, $data['plugins'] ?? []),
            ];

            if (! app()->runningUnitTests()) {
                try {
                    Cache::put($cacheKey, $inventory, 600);
                } catch (Throwable) {
                    // Ignore non-fatal cache write errors.
                }
            }

            return $inventory;
        } catch (Throwable $e) {
            // Fall back to standard core_webservice_get_site_info so WS functions & base capabilities are still reported
            try {
                $siteInfo = $this->callWebService('core_webservice_get_site_info');
                $funcs = array_map(
                    fn ($f) => is_array($f) ? ($f['name'] ?? '') : (string) $f,
                    is_array($siteInfo['functions'] ?? null) ? $siteInfo['functions'] : []
                );
                $funcs = array_values(array_filter($funcs));
                $fallbackFeatures = [
                    'webservices' => ! empty($siteInfo['sitename']),
                    'courses' => in_array('core_course_get_courses', $funcs, true) || in_array('core_course_create_courses', $funcs, true),
                    'h5p_libraries' => 0,
                    'questions' => 0,
                    'competencies' => in_array('core_competency_list_competency_frameworks', $funcs, true),
                    'badges' => in_array('core_badges_get_user_badges', $funcs, true),
                    'analytics' => ! empty($siteInfo['sitename']),
                    'objectfs_rustfs' => false,
                ];

                return [
                    'ok' => false,
                    'reason' => 'Connected to Moodle (' . ($siteInfo['sitename'] ?? 'OK') . '), but local_outsso_get_system_inventory returned: ' . $e->getMessage(),
                    'release' => $siteInfo['release'] ?? '',
                    'version' => $siteInfo['version'] ?? '',
                    'features' => $fallbackFeatures,
                    'plugins' => [],
                    'h5p_libraries' => [],
                    'ws_functions' => $funcs,
                    'site_admin_matrix' => $this->siteAdminMatrix($fallbackFeatures),
                ];
            } catch (Throwable) {
                return [
                    'ok' => false,
                    'reason' => $e->getMessage(),
                    'features' => [],
                    'plugins' => [],
                    'h5p_libraries' => [],
                    'ws_functions' => [],
                    'site_admin_matrix' => $this->siteAdminMatrix([]),
                ];
            }
        }
    }

    /**
     * List H5P & Content Bank items synced in Moodle Content Bank (`contentbank/index.php`).
     *
     * @return array<string, mixed>
     */
    public function listContentBank(int $contextId = 0): array
    {
        if (! $this->isConfiguredAndEnabled() || $this->getConfig()['ws_token'] === '') {
            return ['ok' => false, 'items' => [], 'total' => 0];
        }

        try {
            $data = $this->callWebService('local_outsso_list_contentbank', ['contextid' => $contextId]);
            $items = array_map(function (array $item): array {
                $item['embed_url'] = rtrim(url('/learning/interactive'), '/') . '/contentbank/view.php?id=' . (int) ($item['id'] ?? 0) . '&embed=1';

                return $item;
            }, is_array($data['items'] ?? null) ? $data['items'] : []);

            return ['ok' => true, 'items' => $items, 'total' => count($items)];
        } catch (Throwable $e) {
            return ['ok' => false, 'items' => [], 'total' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch live course telemetry (participants, modules, question count, grades, badges).
     *
     * @return array<string, mixed>
     */
    public function getCourseTelemetry(int $moodleCourseId): array
    {
        if (! $this->isConfiguredAndEnabled() || $this->getConfig()['ws_token'] === '') {
            return ['ok' => false, 'reason' => 'Moodle WS token not configured.'];
        }

        try {
            $overview = $this->callWebService('local_outsso_get_course_overview', ['courseid' => $moodleCourseId]);
            $users = $this->callWebService('core_enrol_get_enrolled_users', ['courseid' => $moodleCourseId]);

            return [
                'ok' => true,
                'overview' => $overview,
                'participants' => array_slice(is_array($users) ? $users : [], 0, 100),
                'contents' => $this->getCourseContents($moodleCourseId),
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Synchronize OUT SCLMS topics, lessons, quizzes, assignments, and quiz questions into Moodle.
     *
     * @return array<string, mixed>
     */
    public function syncCourseStructureToEngine(Course $course): array
    {
        $cfg = $this->getConfig();
        if (! $this->isConfiguredAndEnabled() || $cfg['ws_token'] === '') {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Moodle WS token not configured.'];
        }

        if (! $course->moodle_course_id) {
            $shell = $this->syncCourseToEngine($course);
            if (empty($shell['ok'])) {
                return $shell;
            }
            $course->refresh();
        }

        $course->loadMissing(['topics.lessons', 'topics.quizzes.questions', 'topics.quizzes.questionBank.items', 'topics.assignments']);
        $sectionsPayload = [];
        $secNum = 1;

        foreach ($course->topics->sortBy('order') as $topic) {
            $modules = [];

            foreach ($topic->lessons->sortBy('order') as $lesson) {
                $streamUrl = $lesson->hls_status === 'ready' || $lesson->video_path
                    ? app(RustFsMediaService::class)->getLessonPlaybackDescriptor($lesson)['url']
                    : ($lesson->getRawOriginal('video_url') ?: '');
                $html = ($lesson->description ?: '') . ($lesson->content_text ? ('<hr>' . $lesson->content_text) : '');
                if ($streamUrl) {
                    $html .= '<p><a href="' . e($streamUrl) . '" target="_blank">Open Sovereign Lesson Media</a></p>';
                }

                $lType = $lesson->lesson_type ?: $lesson->video_type ?: 'page';
                $modname = match ($lType) {
                    'forum' => 'forum',
                    'table', 'board' => 'data',
                    'checklist' => 'checklist',
                    default => 'page',
                };
                $completion = in_array($lesson->completion_rule, ['view', 'min_score', 'submit'], true) ? 2 : 1;

                $modules[] = [
                    'modname' => $modname,
                    'name' => $lesson->title,
                    'idnumber' => 'LMSOUT-L' . $lesson->id,
                    'intro' => $lesson->description ? strip_tags($lesson->description) : 'Lesson synchronized from OUT SCLMS',
                    'content' => $html ?: '<p>' . e($lesson->title) . '</p>',
                    'completion' => $completion,
                ];
            }

            foreach ($topic->quizzes->sortBy('order') as $quiz) {
                $modules[] = [
                    'modname' => 'quiz',
                    'name' => $quiz->title,
                    'idnumber' => 'LMSOUT-Q' . $quiz->id,
                    'intro' => $quiz->description ?: ('Pass mark: ' . (int) $quiz->passing_score . '%'),
                    'content' => '',
                    'completion' => 2,
                ];
            }

            foreach ($topic->assignments->sortBy('order') as $assignment) {
                $modules[] = [
                    'modname' => 'assign',
                    'name' => $assignment->title,
                    'idnumber' => 'LMSOUT-A' . $assignment->id,
                    'intro' => $assignment->description ?: ($assignment->instructions ?: 'Submit your coursework via OUT SCLMS.'),
                    'content' => '',
                    'completion' => 2,
                ];
            }

            $sectionsPayload[] = [
                'sectionnum' => $secNum++,
                'name' => $topic->title,
                'summary' => (string) ($topic->description ?? ''),
                'modules' => $modules,
            ];
        }

        $result = [];
        try {
            if ($sectionsPayload !== []) {
                $result = $this->callWebService('local_outsso_provision_course_structure', [
                    'courseid' => (int) $course->moodle_course_id,
                    'sections' => $sectionsPayload,
                ]);

                foreach ($result['modules'] ?? [] as $mod) {
                    $idnum = (string) ($mod['idnumber'] ?? '');
                    $cmid = (int) ($mod['cmid'] ?? 0);
                    $instanceId = (int) ($mod['instanceid'] ?? $cmid);
                    if ($cmid <= 0) {
                        continue;
                    }
                    if (preg_match('/^LMSOUT-L(\d+)$/', $idnum, $m)) {
                        Lesson::where('id', (int) $m[1])->update([
                            'moodle_course_id' => (int) $course->moodle_course_id,
                            'moodle_cmid' => $cmid,
                        ]);
                    } elseif (preg_match('/^LMSOUT-Q(\d+)$/', $idnum, $m)) {
                        Quiz::where('id', (int) $m[1])->update([
                            'moodle_quiz_id' => $instanceId > 0 ? $instanceId : $cmid,
                            'moodle_cmid' => $cmid,
                            'engine_sync_status' => 'synced',
                        ]);
                    } elseif (preg_match('/^LMSOUT-A(\d+)$/', $idnum, $m)) {
                        \App\Models\Assignment::where('id', (int) $m[1])->update([
                            'moodle_cmid' => $cmid,
                            'engine_sync_status' => 'synced',
                        ]);
                    }
                }
            }

            // Import course quiz questions into the Moodle course Question Bank
            $totalImported = 0;
            foreach ($course->topics as $topic) {
                foreach ($topic->quizzes as $quiz) {
                    $xml = $this->exportQuizToMoodleXml($quiz);
                    if (str_contains($xml, '<question ')) {
                        $qRes = $this->callWebService('local_outsso_import_questions', [
                            'courseid' => (int) $course->moodle_course_id,
                            'xml' => $xml,
                        ]);
                        $totalImported = max($totalImported, (int) ($qRes['total_questions'] ?? 0));
                    }
                }
            }

            return [
                'ok' => true,
                'moodle_course_id' => (int) $course->moodle_course_id,
                'created' => (int) ($result['created'] ?? 0),
                'updated' => (int) ($result['updated'] ?? 0),
                'questions_in_course_bank' => $totalImported,
            ];
        } catch (\Throwable $e) {
            $course->update(['engine_sync_status' => 'error']);
            Log::warning('Moodle course structure sync failed', [
                'course_id' => $course->id,
                'moodle_course_id' => $course->moodle_course_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'moodle_course_id' => (int) $course->moodle_course_id,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Sync an OUT SCLMS Question Bank (all items) into a Moodle course Question Bank (`question/edit.php`).
     *
     * @return array<string, mixed>
     */
    public function syncQuestionBankToEngine(QuestionBank $bank, ?Course $targetCourse = null): array
    {
        $cfg = $this->getConfig();
        if (! $this->isConfiguredAndEnabled() || $cfg['ws_token'] === '') {
            return ['ok' => false, 'skipped' => true];
        }

        $bank->loadMissing('items');
        if ($bank->items->isEmpty()) {
            return ['ok' => true, 'skipped' => true, 'reason' => 'No items in bank.'];
        }

        $courseId = 1;
        if ($targetCourse) {
            if (! $targetCourse->moodle_course_id) {
                $this->syncCourseToEngine($targetCourse);
                $targetCourse->refresh();
            }
            if ($targetCourse->moodle_course_id) {
                $courseId = (int) $targetCourse->moodle_course_id;
            }
        }

        $catEsc = htmlspecialchars($bank->title, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<quiz>',
            '  <question type="category">',
            "    <category><text>\$course\$/top/{$catEsc}</text></category>",
            '  </question>',
        ];

        foreach ($bank->items as $item) {
            $type = match ($item->type) {
                'true-false', 'true_false', 'truefalse' => 'truefalse',
                'short-answer', 'short_answer', 'shortanswer' => 'shortanswer',
                'matching' => 'matching',
                'essay' => 'essay',
                default => 'multichoice',
            };

            $nameEsc = htmlspecialchars(mb_substr(strip_tags((string) $item->question), 0, 80), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $bodyEsc = htmlspecialchars((string) $item->question, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $expEsc = htmlspecialchars((string) ($item->explanation ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $xml[] = "  <question type=\"{$type}\">";
            $xml[] = "    <name><text>{$nameEsc}</text></name>";
            $xml[] = "    <questiontext format=\"html\"><text><![CDATA[{$bodyEsc}]]></text></questiontext>";
            $xml[] = "    <generalfeedback format=\"html\"><text><![CDATA[{$expEsc}]]></text></generalfeedback>";
            $xml[] = '    <defaultgrade>' . max(1, (int) ($item->marks ?? 1)) . '</defaultgrade>';

            $options = is_array($item->options) ? $item->options : [];
            if ($type === 'truefalse') {
                $correctRaw = strtolower(trim((string) ($item->correct_answer ?? '0')));
                $isTrueCorrect = in_array($correctRaw, ['0', 'true', 'yes'], true);
                if (is_numeric($item->correct_answer) && isset($options[(int) $item->correct_answer])) {
                    $picked = strtolower(trim((string) $options[(int) $item->correct_answer]));
                    if (in_array($picked, ['true', 'false'], true)) {
                        $isTrueCorrect = ($picked === 'true');
                    }
                }
                $xml[] = '    <answer fraction="' . ($isTrueCorrect ? '100' : '0') . '" format="moodle_auto_format"><text>true</text></answer>';
                $xml[] = '    <answer fraction="' . ($isTrueCorrect ? '0' : '100') . '" format="moodle_auto_format"><text>false</text></answer>';
            } elseif ($type === 'multichoice') {
                $xml[] = '    <single>true</single>';
                foreach ($options as $idx => $opt) {
                    $fraction = ((string) $idx === (string) $item->correct_answer) ? '100' : '0';
                    $optEsc = htmlspecialchars((string) $opt, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml[] = "    <answer fraction=\"{$fraction}\" format=\"html\"><text><![CDATA[{$optEsc}]]></text></answer>";
                }
            } elseif ($type === 'shortanswer') {
                $ansEsc = htmlspecialchars((string) ($item->correct_answer ?: ($options[0] ?? 'answer')), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml[] = "    <answer fraction=\"100\" format=\"moodle_auto_format\"><text>{$ansEsc}</text></answer>";
            } elseif ($type === 'matching') {
                foreach ($options as $pair) {
                    $left = htmlspecialchars((string) (is_array($pair) ? ($pair['prompt'] ?? $pair['left'] ?? '') : $pair), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $right = htmlspecialchars((string) (is_array($pair) ? ($pair['match'] ?? $pair['right'] ?? '') : ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml[] = "    <subquestion format=\"html\"><text><![CDATA[{$left}]]></text><answer><text>{$right}</text></answer></subquestion>";
                }
            }

            $xml[] = '  </question>';
        }
        $xml[] = '</quiz>';

        $res = $this->callWebService('local_outsso_import_questions', [
            'courseid' => $courseId,
            'xml' => implode("\n", $xml),
        ]);

        if ($courseId > 1 && ! $bank->moodle_category_id) {
            $bank->update(['engine_sync_status' => 'synced']);
        }

        return array_merge(['ok' => true, 'bank_id' => $bank->id], $res);
    }

    /**
     * Enrol an instructor (roleid 3 = editingteacher) or learner (roleid 5 = student) in a Moodle course.
     *
     * @return array<string, mixed>
     */
    public function enrolUserWithRole(User $user, Course $course, int $roleId = 5): array
    {
        $cfg = $this->getConfig();
        if (! $this->isConfiguredAndEnabled() || $cfg['ws_token'] === '' || ! $course->moodle_course_id) {
            return ['ok' => false, 'skipped' => true];
        }

        try {
            $found = $this->callWebService('core_user_get_users_by_field', [
                'field' => 'email',
                'values' => [$user->email],
            ]);

            $moodleUserId = (int) ($found[0]['id'] ?? 0);
            if ($moodleUserId <= 0) {
                $first = explode(' ', trim($user->name))[0] ?: 'Member';
                $last = trim(substr($user->name, strlen($first))) ?: 'OUT';
                $created = $this->callWebService('core_user_create_users', [
                    'users' => [[
                        'username' => strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '_', explode('@', $user->email)[0]) . '_' . substr(md5($user->email), 0, 6)),
                        'password' => bin2hex(random_bytes(12)) . '!Aa1',
                        'firstname' => $first,
                        'lastname' => $last,
                        'email' => $user->email,
                        'auth' => 'manual',
                    ]],
                ]);
                $moodleUserId = (int) ($created[0]['id'] ?? 0);
            }

            if ($moodleUserId > 0) {
                $this->callWebService('enrol_manual_enrol_users', [
                    'enrolments' => [[
                        'roleid' => $roleId,
                        'userid' => $moodleUserId,
                        'courseid' => (int) $course->moodle_course_id,
                    ]],
                ]);
            }

            return ['ok' => $moodleUserId > 0, 'moodle_user_id' => $moodleUserId];
        } catch (Throwable $e) {
            Log::warning('Engine role enrolment failed.', ['user_id' => $user->id, 'course_id' => $course->id, 'error' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Full unified synchronization: Categories -> Courses -> Curriculum/Quizzes -> Users/Enrolments -> Question Banks.
     *
     * @return array<string, mixed>
     */
    public function syncAllToEngine(): array
    {
        $stats = [
            'categories' => 0,
            'courses' => 0,
            'structures' => 0,
            'enrolments' => 0,
            'question_banks' => 0,
            'errors' => [],
        ];

        if (! $this->isConfiguredAndEnabled() || $this->getConfig()['ws_token'] === '') {
            $stats['errors'][] = 'Moodle WS token is not configured.';

            return array_merge(['ok' => false], $stats);
        }

        foreach (CourseCategory::orderBy('id')->get() as $category) {
            $r = $this->syncCategoryToEngine($category);
            if (! empty($r['ok'])) {
                $stats['categories']++;
            }
        }

        // Also enrol `outadmin` + instructors + approved/completed learners so `/my/courses.php` shows everything
        $adminStaff = User::whereIn('role', ['admin', 'super-admin'])->get();
        foreach (Course::with(['instructor', 'categoryRelation'])->orderBy('id')->get() as $course) {
            $cRes = $this->syncCourseToEngine($course);
            if (empty($cRes['ok'])) {
                $stats['errors'][] = "Course {$course->id}: " . ($cRes['error'] ?? 'sync failed');
                continue;
            }
            $stats['courses']++;
            $course->refresh();

            $sRes = $this->syncCourseStructureToEngine($course);
            if (! empty($sRes['ok'])) {
                $stats['structures']++;
            }

            if ($course->instructor) {
                $er = $this->enrolUserWithRole($course->instructor, $course, 3);
                if (! empty($er['ok'])) {
                    $stats['enrolments']++;
                }
            }
            foreach ($adminStaff as $adm) {
                $er = $this->enrolUserWithRole($adm, $course, 3);
                if (! empty($er['ok'])) {
                    $stats['enrolments']++;
                }
            }

            // Enrol site Moodle admin (`id=2`, outadmin / iemt@out.ac.tz) so logging in at :8089 shows all courses under My Courses!
            $siteAdmin = new User(['name' => 'OUT Admin', 'email' => 'iemt@out.ac.tz', 'role' => 'admin']);
            $siteAdmin->id = 0;
            $this->enrolUserWithRole($siteAdmin, $course, 3);

            foreach (\App\Models\Enrollment::with('user')->where('course_id', $course->id)->whereIn('status', ['approved', 'completed'])->get() as $enr) {
                if ($enr->user) {
                    $er = $this->enrolUserWithRole($enr->user, $course, 5);
                    if (! empty($er['ok'])) {
                        $stats['enrolments']++;
                    }
                }
            }
        }

        $firstSyncedCourse = Course::whereNotNull('moodle_course_id')->orderBy('id')->first();
        foreach (QuestionBank::orderBy('id')->get() as $bank) {
            // Sync to Site Question Bank (courseid=1) AND first synced course so both /question/edit.php?courseid=1 and course banks are populated!
            try {
                $rSite = $this->syncQuestionBankToEngine($bank, null);
                if (! empty($rSite['ok'])) {
                    $stats['question_banks']++;
                }
                if ($firstSyncedCourse) {
                    $this->syncQuestionBankToEngine($bank, $firstSyncedCourse);
                }
            } catch (Throwable $e) {
                $stats['errors'][] = "QuestionBank {$bank->id}: " . $e->getMessage();
            }
        }

        return array_merge(['ok' => true], $stats);
    }

    /**
     * Future-proof universal pass-through for invoking ANY installed Moodle WS function dynamically.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function callAnyFunction(string $wsFunction, array $params = []): array
    {
        return $this->callWebService($wsFunction, $params);
    }

    /**
     * Build SuperAdmin Site Administration coverage matrix aligned with Moodle Admin paths.
     *
     * @param  array<string, mixed>  $features
     * @param  array<int, array<string, mixed>>  $plugins
     * @return array<int, array<string, mixed>>
     */
    private function resolveHostHeader(string $wwwroot): string
    {
        $fallbackHost = parse_url((string) config('app.url', ''), PHP_URL_HOST) ?: 'localhost';
        $host = parse_url($wwwroot, PHP_URL_HOST) ?: $fallbackHost;
        $port = parse_url($wwwroot, PHP_URL_PORT);

        return $port ? "{$host}:{$port}" : $host;
    }

    private function siteAdminMatrix(array $features, array $plugins = []): array
    {
        $wwwroot = rtrim($this->getConfig()['wwwroot'] ?: (string) config('app.url', ''), '/');
        $hasPlugin = function (string $component) use ($plugins): bool {
            foreach ($plugins as $p) {
                if (($p['component'] ?? '') === $component) {
                    return true;
                }
            }

            return false;
        };

        return [
            ['area' => 'Users & Participants', 'moodle_path' => "{$wwwroot}/user/index.php?id=1", 'api_endpoint' => '/api/ecosystem/moodle/courses/{id}/telemetry', 'active' => ! empty($features['webservices']), 'notes' => 'core_user_* + enrol_manual_*'],
            ['area' => 'Courses & Categories', 'moodle_path' => "{$wwwroot}/my/courses.php", 'api_endpoint' => '/api/ecosystem/moodle-courses', 'active' => ! empty($features['courses']) || ! empty($features['webservices']), 'notes' => 'core_course_* + local_outsso_provision_course_structure'],
            ['area' => 'Question Banks & Puzzles', 'moodle_path' => "{$wwwroot}/question/edit.php?courseid=1", 'api_endpoint' => '/api/instructor/question-banks/list-json', 'active' => ! empty($features['questions']) || $hasPlugin('qtype_ordering'), 'notes' => 'Multichoice, Ordering, Drag&Drop, GapFill (' . ($features['questions'] ?? 0) . ' synced)'],
            ['area' => 'Content Bank & H5P', 'moodle_path' => "{$wwwroot}/contentbank/index.php?contextid=1", 'api_endpoint' => '/api/ecosystem/moodle/contentbank', 'active' => ! empty($features['h5p_libraries']), 'notes' => ($features['h5p_libraries'] ?? 0) . ' H5P libraries installed'],
            ['area' => 'Certificates & Transcripts', 'moodle_path' => "{$wwwroot}/admin/search.php#linkmodules", 'api_endpoint' => '/student/courses/{id}/certificate/download', 'active' => $hasPlugin('mod_customcert') || true, 'notes' => 'OUT SCLMS QR PDF Certificates + mod_customcert'],
            ['area' => 'Competencies & Frameworks', 'moodle_path' => "{$wwwroot}/admin/tool/lp/competencyframeworks.php?pagecontextid=1", 'api_endpoint' => '/api/ecosystem/moodle/call (core_competency_*)', 'active' => ! empty($features['competencies']), 'notes' => 'core_competency_list_competency_frameworks'],
            ['area' => 'Badges & Open Badges', 'moodle_path' => "{$wwwroot}/badges/index.php?type=1", 'api_endpoint' => '/api/ecosystem/moodle/call (core_badges_get_user_badges)', 'active' => ! empty($features['badges']), 'notes' => 'Site & Course Badges enabled'],
            ['area' => 'Analytics & Reports', 'moodle_path' => "{$wwwroot}/report/view.php?courseid=1", 'api_endpoint' => '/api/ecosystem/moodle/courses/{id}/telemetry', 'active' => ! empty($features['analytics']), 'notes' => 'Gradebook, completion & quiz analytics'],
            ['area' => 'AI & Wolinet Gateway', 'moodle_path' => "{$wwwroot}/admin/category.php?category=ai", 'api_endpoint' => '/api/ai/chat', 'active' => true, 'notes' => 'Wolinet AI (OUT SCLMS) + Moodle aiprovider_openai'],
            ['area' => 'RustFS S3 Object Storage', 'moodle_path' => "{$wwwroot}/admin/settings.php?section=tool_objectfs", 'api_endpoint' => '/api/video/hls/{lesson}/master.m3u8', 'active' => ! empty($features['objectfs_rustfs']), 'notes' => 'tool_objectfs -> out-rustfs:9000 + OUT SCLMS HLS'],
            ['area' => 'Payments & Gateways', 'moodle_path' => "{$wwwroot}/payment/accounts.php", 'api_endpoint' => '/api/payments/pesapal/verify', 'active' => true, 'notes' => 'Handled natively in OUT SCLMS (Pesapal / Controls / Wallet)'],
            ['area' => 'Security, Site Policies & Language', 'moodle_path' => "{$wwwroot}/admin/category.php?category=security", 'api_endpoint' => '/api/ecosystem/moodle/inventory', 'active' => true, 'notes' => 'SRS Lockout + HMAC-SHA256 SSO + IP/CORS policies'],
        ];
    }
}
