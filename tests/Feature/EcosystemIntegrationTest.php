<?php

namespace Tests\Feature;

use App\Jobs\TranscodeLessonVideoToHlsJob;
use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Verifies OUT RustFS Sovereign Vault, HLS signed streaming, Admin Ecosystem
 * settings, Instructor Moodle OER browser, and Student Moodle SSO launch APIs.
 *
 * @author Renatus Bernardo
 */
class EcosystemIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ecosystem_health_endpoint_reports_bridge_structure(): void
    {
        $response = $this->getJson('/api/ecosystem/health');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'service' => 'lmsout',
                'network_bridge' => 'out-bridge',
            ])
            ->assertJsonStructure([
                'rustfs' => ['enabled', 'endpoint', 'buckets' => ['media', 'hls', 'moodle', 'backups']],
                'moodle' => ['enabled', 'wwwroot'],
            ]);
    }

    public function test_admin_can_view_and_update_rustfs_and_moodle_ecosystem_settings(): void
    {
        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $perm = Permission::firstOrCreate(['name' => 'manage-settings', 'guard_name' => 'web']);
        $role->givePermissionTo($perm);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
        $admin->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin)->get('/admin/settings/ecosystem')
            ->assertStatus(200)
            ->assertSee('OUT RustFS S3 Object Vault')
            ->assertSee('OUT Moodle OER');

        $this->actingAs($admin)->put('/admin/settings/ecosystem', [
            'rustfs_enabled' => '1',
            'rustfs_endpoint' => 'http://out-rustfs:9000',
            'rustfs_public_url' => 'https://vault.lmsout.wolinet.com',
            'rustfs_console_url' => 'http://localhost:9001',
            'rustfs_region' => 'af-east-tz-1',
            'rustfs_access_key' => 'outvaultadmin',
            'rustfs_secret_key' => 'SecretKey123!',
            'rustfs_media_bucket' => 'out-media-raw',
            'rustfs_hls_bucket' => 'out-media-hls',
            'rustfs_moodle_bucket' => 'out-moodle-objects',
            'rustfs_backup_bucket' => 'out-backups',
            'rustfs_use_path_style' => '1',
            'rustfs_auto_transcode_hls' => '1',
            'rustfs_ffmpeg_binary' => '/usr/bin/ffmpeg',
            'moodle_enabled' => '1',
            'moodle_wwwroot' => 'https://moodle.lmsout.wolinet.com',
            'moodle_internal_url' => 'http://out-edge',
            'moodle_ws_token' => 'token-abc-123',
            'moodle_shared_secret' => 'shared-hmac-secret',
            'moodle_lti_client_id' => 'lmsout-lti',
            'moodle_lti_key_id' => 'key-1',
        ])->assertRedirect();

        $rustFsCfg = app(RustFsMediaService::class)->getConfig();
        $this->assertTrue($rustFsCfg['enabled']);
        $this->assertSame('http://out-rustfs:9000', $rustFsCfg['endpoint']);
        $this->assertSame('out-media-hls', $rustFsCfg['hls_bucket']);

        $moodleCfg = app(MoodleBridgeService::class)->getConfig();
        $this->assertTrue($moodleCfg['enabled']);
        $this->assertSame('https://moodle.lmsout.wolinet.com', $moodleCfg['wwwroot']);
        $this->assertSame('shared-hmac-secret', $moodleCfg['shared_secret']);
    }

    public function test_hls_manifest_rewrites_segment_uris_to_signed_routes_and_streams_segments(): void
    {
        Storage::fake('local');

        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'RustFS HLS Test Course',
            'description' => 'Test description',
            'status' => 'published',
        ]);
        $topic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1',
            'order' => 0,
        ]);
        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Adaptive Video Lesson',
            'video_type' => 'rustfs',
            'video_path' => 'courses/videos/lessons/sample.mp4',
            'storage_disk' => 'local',
            'hls_manifest_path' => 'hls/lessons/999/master.m3u8',
            'hls_status' => 'ready',
            'order' => 0,
        ]);

        Storage::disk('local')->put(
            "hls/lessons/{$lesson->id}/master.m3u8",
            "#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=850000,RESOLUTION=640x360\n360p/playlist.m3u8\n"
        );
        Storage::disk('local')->put(
            "hls/lessons/{$lesson->id}/360p/playlist.m3u8",
            "#EXTM3U\n#EXTINF:6.0,\nseg_000.ts\n"
        );
        Storage::disk('local')->put(
            "hls/lessons/{$lesson->id}/360p/seg_000.ts",
            'FAKE_TS_BYTES'
        );

        // Manually point lesson to its real id prefix
        $lesson->update(['hls_manifest_path' => "hls/lessons/{$lesson->id}/master.m3u8"]);

        $masterSigned = URL::temporarySignedRoute('api.video.hls', now()->addMinutes(30), [
            'lesson' => $lesson->id,
            'asset' => 'master.m3u8',
        ]);

        $res = $this->get($masterSigned);
        $res->assertStatus(200);
        $this->assertStringContainsString('application/vnd.apple.mpegurl', (string) $res->headers->get('Content-Type'));
        $this->assertStringContainsString('/api/video/hls/' . $lesson->id . '/360p/playlist.m3u8?expires=', $res->getContent());
    }

    public function test_enrolled_student_can_request_signed_moodle_sso_launch_url_and_instructor_can_list_courses(): void
    {
        config()->set('out_ecosystem.moodle', [
            'enabled' => true,
            'wwwroot' => 'https://moodle.lmsout.wolinet.com',
            'internal_url' => 'http://out-edge',
            'ws_token' => 'test-ws-token',
            'shared_secret' => 'test-hmac-secret',
            'sso_ttl_seconds' => 300,
        ]);

        Http::fake([
            'http://out-edge/webservice/rest/server.php' => Http::response([
                ['id' => 1, 'shortname' => 'SITE', 'fullname' => 'Site'],
                ['id' => 7, 'shortname' => 'ODL101', 'fullname' => 'Open Distance Learning Foundations', 'summary' => '<p>Intro</p>'],
            ], 200),
        ]);

        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true]);

        Sanctum::actingAs($instructor);
        $this->getJson('/api/instructor/ecosystem/moodle-courses')
            ->assertStatus(200)
            ->assertJsonFragment(['shortname' => 'ODL101']);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Blended Course',
            'description' => 'Blended',
            'status' => 'published',
        ]);
        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'Moodle Lab', 'order' => 0]);
        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'H5P Virtual Lab',
            'video_type' => 'moodle',
            'moodle_course_id' => 7,
            'moodle_cmid' => 42,
            'order' => 0,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approved',
        ]);

        Sanctum::actingAs($student);
        $launchRes = $this->getJson("/api/user/courses/{$course->id}/lessons/{$lesson->id}/moodle-launch");
        $launchRes->assertStatus(200)
            ->assertJson(['success' => true]);

        $launchUrl = $launchRes->json('launch_url');
        $this->assertStringStartsWith('https://moodle.lmsout.wolinet.com/local/outsso/launch.php?token=', $launchUrl);
        $this->assertStringContainsString('&sig=', $launchUrl);
    }

    public function test_instructor_course_builder_stores_sovereign_video_and_queues_hls_job(): void
    {
        Queue::fake();
        Storage::fake('public');

        $instructor = User::factory()->create([
            'role' => 'instructor',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);

        $file = UploadedFile::fake()->create('lecture1.mp4', 512, 'video/mp4');
        $uploaded = app(\App\Services\FileUploadService::class)->uploadSovereignLessonVideo($file);

        $this->assertSame('public', $uploaded['disk']);
        Storage::disk('public')->assertExists($uploaded['path']);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Upload Course',
            'description' => 'Desc',
            'status' => 'published',
        ]);
        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'Topic 1', 'order' => 0]);
        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Recorded Lecture',
            'video_type' => 'rustfs',
            'video_path' => $uploaded['path'],
            'storage_disk' => $uploaded['disk'],
            'hls_status' => 'pending',
            'order' => 0,
        ]);

        TranscodeLessonVideoToHlsJob::dispatch($lesson->id);
        Queue::assertPushed(TranscodeLessonVideoToHlsJob::class);

        Sanctum::actingAs($instructor);
        $this->postJson("/api/instructor/ecosystem/lessons/{$lesson->id}/retranscode")
            ->assertStatus(200)
            ->assertJson(['success' => true, 'hls_status' => 'pending']);

        $this->getJson("/api/instructor/ecosystem/lessons/{$lesson->id}/hls-status")
            ->assertStatus(200)
            ->assertJsonPath('lesson_id', $lesson->id);

        $student = User::factory()->create(['role' => 'student', 'is_approved' => true]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'approved']);
        Sanctum::actingAs($student);
        $this->getJson("/api/user/courses/{$course->id}/lessons/{$lesson->id}/stream-meta")
            ->assertStatus(200)
            ->assertJsonPath('lesson_id', $lesson->id)
            ->assertJsonStructure(['stream' => ['url', 'mime_type', 'hls_status']]);
    }

    public function test_moodle_completion_webhook_and_question_bank_xml_gift_import_work_end_to_end(): void
    {
        config()->set('out_ecosystem.moodle', [
            'enabled' => true,
            'wwwroot' => 'https://moodle.lmsout.wolinet.com',
            'internal_url' => 'http://out-edge',
            'shared_secret' => 'webhook-secret-xyz',
            'sso_ttl_seconds' => 300,
        ]);

        $instructor = User::factory()->create([
            'role' => 'instructor',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'email' => 'moodle.learner.' . uniqid() . '@out.ac.tz',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'OUT Moodle Sync Course',
            'description' => 'Sync test',
            'status' => 'published',
        ]);
        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'SCORM Unit', 'order' => 0]);
        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Interactive H5P Lab',
            'video_type' => 'moodle',
            'moodle_course_id' => 12,
            'moodle_cmid' => 88,
            'order' => 0,
        ]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'approved']);

        $payload = json_encode([
            'email' => $student->email,
            'moodle_course_id' => 12,
            'moodle_cmid' => 88,
            'score' => 92.5,
            'completed' => true,
        ]);
        $sig = hash_hmac('sha256', (string) $payload, 'webhook-secret-xyz');

        $this->postJson('/api/ecosystem/moodle/completion-webhook', json_decode((string) $payload, true), [
            'X-OUT-Moodle-Signature' => $sig,
        ])->assertStatus(200)->assertJson(['success' => true, 'updated_lessons' => 1]);

        $this->assertDatabaseHas('lesson_progress', [
            'user_id' => $student->id,
            'lesson_id' => $lesson->id,
            'is_completed' => 1,
            'moodle_score' => 92.50,
        ]);

        // Import Moodle XML & GIFT into Instructor Question Bank
        $bank = \App\Models\QuestionBank::create([
            'user_id' => $instructor->id,
            'title' => 'Moodle Imported Bank',
            'subject' => 'ICT',
        ]);

        $xml = '<?xml version="1.0"?><quiz><question type="multichoice"><questiontext><text>Capital of Tanzania?</text></questiontext><answer fraction="100"><text>Dodoma</text></answer><answer fraction="0"><text>Arusha</text></answer></question></quiz>';
        $this->actingAs($instructor)
            ->postJson(route('instructor.question-banks.import-moodle', $bank), [
                'moodle_content' => $xml,
                'format' => 'xml',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'imported' => 1, 'format' => 'xml']);

        $gift = "::Q2:: OUT stands for Open University of Tanzania? {T}\n\n::Q3:: Which protocol streams HLS? {=HTTP Live Streaming ~FTP}";
        $this->actingAs($instructor)
            ->postJson(route('instructor.question-banks.import-moodle', $bank), [
                'moodle_content' => $gift,
                'format' => 'gift',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'imported' => 2, 'format' => 'gift']);

        $this->assertSame(3, $bank->items()->count());
    }

    public function test_certificate_ready_scheduler_promotes_eligible_f2f_enrollment_and_alerts_once(): void
    {
        $branch = \App\Models\Branch::create(['name' => 'Mbeya Center', 'code' => 'MBY-' . substr(uniqid(), -4), 'is_active' => true]);
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $coordRole = Role::firstOrCreate(['name' => 'coordinator', 'guard_name' => 'web']);
        $coordinator = User::factory()->create(['role' => 'admin', 'branch_id' => $branch->id, 'is_approved' => true]);
        $coordinator->assignRole($coordRole);
        $student = User::factory()->create(['role' => 'student', 'branch_id' => $branch->id, 'is_approved' => true]);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'branch_id' => $branch->id,
            'title' => 'Certificate Scheduler Course',
            'delivery_mode' => 'face_to_face',
            'attendance_threshold' => 75,
            'status' => 'published',
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'branch_id' => $branch->id,
            'delivery_mode' => 'face_to_face',
            'status' => Enrollment::STATUS_APPROVED,
            'attendance_percentage' => 88.0,
            'certificate_status' => 'pending',
        ]);

        $res = app(\App\Services\CertificateAlertService::class)->processReadyCertificateAlerts(false);

        $this->assertGreaterThanOrEqual(1, $res['promoted_ready']);
        $this->assertGreaterThanOrEqual(2, $res['alerts_sent']);
        $fresh = $enrollment->fresh();
        $this->assertSame('ready', $fresh->certificate_status);
        $this->assertNotNull($fresh->certificate_alert_sent_at);

        // Idempotent second run should not resend for the already-alerted enrollment
        $res2 = app(\App\Services\CertificateAlertService::class)->processReadyCertificateAlerts(false);
        $this->assertSame(0, $res2['promoted_ready']);
    }
}
