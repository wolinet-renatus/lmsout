<?php

/**
 * OUT SCLMS — Zero-Leak White-Label, Private Attachments, Excel Bank Import,
 * Auto-Save Multi-Type Quiz, and Silent Engine Sync Feature Tests.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace Tests\Feature;

use App\Jobs\ProvisionQuizToEngineJob;
use App\Jobs\SyncCourseToEngineJob;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseTopic;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonProgress;
use App\Models\QuestionBank;
use App\Models\QuestionBankItem;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use App\Services\SettingsRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ZeroLeakHeadlessCourseEngineTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeInstructor(): User
    {
        return User::factory()->create([
            'role' => 'instructor',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
    }

    protected function makeStudent(): User
    {
        return User::factory()->create([
            'role' => 'student',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
    }

    public function test_student_and_instructor_views_hide_internal_moodle_and_rustfs_stack(): void
    {
        app(SettingsRepository::class)->set('moodle_enabled', true, 'moodle', 'boolean');
        app(SettingsRepository::class)->set('moodle_wwwroot', 'http://localhost:8089', 'moodle', 'string');
        app(SettingsRepository::class)->set('moodle_shared_secret', 'super-secret-hmac-key', 'moodle', 'string', true);

        $instructor = $this->makeInstructor();
        $bank = QuestionBank::create([
            'user_id' => $instructor->id,
            'title' => 'Algorithms Assessment Pool',
            'subject' => 'CS201',
        ]);

        $this->actingAs($instructor)->get('/instructor/question-banks/' . $bank->id)
            ->assertStatus(200)
            ->assertDontSee('Import from Moodle')
            ->assertDontSee('Import Moodle Questions');

        $student = $this->makeStudent();
        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Interactive Distance Learning',
            'slug' => 'interactive-dl-' . uniqid(),
            'status' => 'published',
            'pricing_model' => 'free',
            'visibility' => 'public',
        ]);
        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'Module 1', 'order' => 0]);
        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Interactive Logic Puzzle Lab',
            'lesson_type' => 'interactive',
            'video_type' => 'moodle',
            'moodle_course_id' => 9,
            'moodle_cmid' => 42,
            'order' => 0,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approved',
            'delivery_mode' => 'online',
            'enrolled_at' => now(),
        ]);

        $res = $this->actingAs($student)->postJson('/student/courses/' . $course->id . '/lesson/load', [
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
        ]);

        $res->assertStatus(200)->assertJson(['success' => true]);
        $html = (string) $res->json('html');
        $this->assertStringContainsString('INTERACTIVE LEARNING LAB', $html);
        $this->assertStringContainsString('/learning/interactive/local/outsso/launch.php', $html);
        $this->assertStringContainsString('&amp;embed=1', $html);
        $this->assertStringNotContainsString('Launch in OUT Moodle', $html);
        $this->assertStringNotContainsString(':8089', $html);
        $this->assertStringNotContainsString('OUT Vault', $html);
    }

    public function test_lesson_attachments_store_and_stream_via_signed_lmsout_url(): void
    {
        Storage::fake('public');
        config(['filesystems.disks.rustfs_media.driver' => 'local']);

        $instructor = $this->makeInstructor();
        $student = $this->makeStudent();

        Queue::fake();

        $attachmentFile = UploadedFile::fake()->createWithContent('syllabus-notes.pdf', '%PDF-1.4 Test Syllabus');

        $response = $this->actingAs($instructor)->post('/instructor/courses', [
            'title' => 'Course With Private Attachments',
            'visibility' => 'public',
            'pricing_model' => 'free',
            'status' => 'draft',
            'topics' => [
                [
                    'title' => 'Unit 1',
                    'lessons' => [
                        [
                            'title' => 'Lesson With Study Packet',
                            'description' => '<p>Read attached notes carefully.</p>',
                            'video_type' => 'url',
                            'video_url' => 'https://example.com/intro.mp4',
                            'duration' => 12,
                        ],
                    ],
                ],
            ],
            'lesson_attachment_0_0_0' => $attachmentFile,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200)->assertJson(['success' => true]);
        Queue::assertPushed(SyncCourseToEngineJob::class);

        $attachment = LessonAttachment::latest('id')->firstOrFail();
        $this->assertSame('syllabus-notes.pdf', $attachment->original_filename);

        $signedUrl = app(RustFsMediaService::class)->attachmentDownloadUrl($attachment);
        $this->assertStringContainsString('/api/lessons/attachments/' . $attachment->id, $signedUrl);

        $download = $this->actingAs($student)->get($signedUrl);
        $download->assertStatus(200);
    }

    public function test_excel_import_randomized_bank_pull_and_autosave_quiz_flow(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeStudent();

        $bank = QuestionBank::create([
            'user_id' => $instructor->id,
            'title' => 'Data Structures Bank',
            'subject' => 'CS202',
        ]);

        // Build real .xlsx spreadsheet using PhpSpreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'difficulty', 'subject', 'explanation'],
            ['FIFO structure?', 'Stack', 'Queue', 'Heap', 'Graph', 'B', 'easy', 'CS202', 'Queue is First-In First-Out'],
            ['LIFO structure?', 'Queue', 'Stack', 'Tree', 'Trie', 'B', 'easy', 'CS202', 'Stack is Last-In First-Out'],
            ['Binary search complexity?', 'O(n)', 'O(log n)', 'O(n^2)', 'O(1)', 'B', 'medium', 'CS202', 'Halves interval each step'],
        ]);

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'qb_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpXlsx);

        try {
            $upload = new UploadedFile($tmpXlsx, 'questions.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $this->actingAs($instructor)->postJson('/instructor/question-banks/' . $bank->id . '/import-csv', [
                'csv_file' => $upload,
            ])->assertStatus(200)->assertJson(['success' => true, 'imported' => 3]);
        } finally {
            @unlink($tmpXlsx);
        }

        $this->assertSame(3, $bank->items()->count());

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Data Structures Course',
            'slug' => 'ds-course-' . uniqid(),
            'status' => 'published',
            'pricing_model' => 'free',
            'visibility' => 'public',
        ]);
        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'Module 1', 'order' => 0]);
        $quiz = Quiz::create([
            'course_topic_id' => $topic->id,
            'question_bank_id' => $bank->id,
            'random_questions_count' => 2,
            'title' => 'Bank Randomized Quiz',
            'passing_score' => 50,
            'time_limit' => 15,
            'order' => 0,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approved',
            'delivery_mode' => 'online',
            'enrolled_at' => now(),
        ]);

        // Load quiz draws 2 random questions cleanly
        $this->actingAs($student)->postJson('/student/courses/' . $course->id . '/quiz/' . $quiz->id . '/load')
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $quiz->refresh();
        $this->assertCount(2, $quiz->questions);

        $firstQ = $quiz->questions->first();
        $secondQ = $quiz->questions->last();

        // Auto-save mid-attempt answer
        $this->actingAs($student)->postJson('/student/courses/' . $course->id . '/quiz/' . $quiz->id . '/save-answer', [
            'question_id' => $firstQ->id,
            'selected_answer' => $firstQ->correct_answer,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('quiz_attempts', [
            'user_id' => $student->id,
            'quiz_id' => $quiz->id,
            'status' => 'in_progress',
        ]);

        // Submit full quiz reusing the in_progress attempt
        $submit = $this->actingAs($student)->postJson('/student/courses/' . $course->id . '/quiz/' . $quiz->id . '/submit', [
            'quiz_id' => $quiz->id,
            'time_taken' => 45,
            'answers' => [
                ['question_id' => $firstQ->id, 'selected_answer' => $firstQ->correct_answer],
                ['question_id' => $secondQ->id, 'selected_answer' => $secondQ->correct_answer],
            ],
        ]);

        $submit->assertStatus(200)->assertJson([
            'success' => true,
            'score' => 100,
            'passed' => true,
        ]);
    }

    public function test_multi_type_questions_grade_short_answer_and_matching_and_xml_exports(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeStudent();

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Multi Type Assessment',
            'slug' => 'multi-type-' . uniqid(),
            'status' => 'published',
            'pricing_model' => 'free',
            'visibility' => 'public',
        ]);
        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'Unit 1', 'order' => 0]);
        $quiz = Quiz::create([
            'course_topic_id' => $topic->id,
            'title' => 'Mixed Quiz',
            'passing_score' => 80,
            'order' => 0,
        ]);

        $qShort = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Capital city of Tanzania?',
            'type' => 'short-answer',
            'options' => [],
            'correct_answer' => 0,
            'correct_answer_text' => 'Dodoma',
            'order' => 0,
        ]);

        $qMatch = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Match protocol to port',
            'type' => 'matching',
            'options' => [
                ['prompt' => 'HTTP', 'match' => '80'],
                ['prompt' => 'HTTPS', 'match' => '443'],
            ],
            'correct_answer' => 0,
            'order' => 1,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approved',
            'delivery_mode' => 'online',
            'enrolled_at' => now(),
        ]);

        $xml = app(MoodleBridgeService::class)->exportQuizToMoodleXml($quiz);
        $this->assertStringContainsString('<question type="shortanswer">', $xml);
        $this->assertStringContainsString('<question type="matching">', $xml);

        $res = $this->actingAs($student)->postJson('/student/courses/' . $course->id . '/quiz/' . $quiz->id . '/submit', [
            'quiz_id' => $quiz->id,
            'answers' => [
                ['question_id' => $qShort->id, 'answer_text' => 'dodoma'],
                ['question_id' => $qMatch->id, 'answer_text' => json_encode(['0' => '80', '1' => '443'])],
            ],
        ]);

        $res->assertStatus(200)->assertJson([
            'success' => true,
            'score' => 100,
            'passed' => true,
        ]);
    }

    public function test_signed_internal_engine_webhook_updates_shadow_attempt_and_promotes_certificate(): void
    {
        app(SettingsRepository::class)->set('moodle_shared_secret', 'webhook-hmac-secret', 'moodle', 'string', true);

        $instructor = $this->makeInstructor();
        $student = $this->makeStudent();

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Certified Competency Course',
            'slug' => 'cert-comp-' . uniqid(),
            'status' => 'published',
            'pricing_model' => 'free',
            'visibility' => 'public',
        ]);
        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'Module 1', 'order' => 0]);
        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Interactive Unit',
            'video_type' => 'moodle',
            'moodle_course_id' => 77,
            'moodle_cmid' => 108,
            'order' => 0,
        ]);
        $quiz = Quiz::create([
            'course_topic_id' => $topic->id,
            'title' => 'Final Exam',
            'passing_score' => 70,
            'moodle_cmid' => 108,
            'order' => 1,
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approved',
            'delivery_mode' => 'online',
            'enrolled_at' => now(),
        ]);

        // Pre-complete lesson
        LessonProgress::create([
            'user_id' => $student->id,
            'lesson_id' => $lesson->id,
            'enrollment_id' => $enrollment->id,
            'is_completed' => true,
            'progress_percentage' => 100,
            'completed_at' => now(),
        ]);

        $payload = json_encode([
            'event_type' => 'quiz_submitted',
            'email' => $student->email,
            'moodle_course_id' => 77,
            'moodle_cmid' => 108,
            'quiz_id' => $quiz->id,
            'external_attempt_id' => 9001,
            'score' => 92,
            'completed' => true,
        ]);

        $sig = hash_hmac('sha256', (string) $payload, 'webhook-hmac-secret');

        $res = $this->call(
            'POST',
            '/api/internal/engine/events',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_OUT_ENGINE_SIGNATURE' => $sig,
            ],
            $payload
        );

        $res->assertStatus(200)->assertJson([
            'success' => true,
            'updated' => [
                'quiz_attempts' => 1,
                'lessons' => 1,
            ],
        ]);

        $this->assertDatabaseHas('quiz_attempts', [
            'user_id' => $student->id,
            'quiz_id' => $quiz->id,
            'score' => 92,
            'passed' => 1,
            'source_engine' => 'headless_engine',
        ]);

        $enrollment->refresh();
        $this->assertSame('issued', $enrollment->certificate_status);
        $this->assertNotEmpty($enrollment->certificate_serial);
    }

    public function test_admin_course_pages_categories_sync_and_native_player_render_without_youtube_embeds(): void
    {
        app(SettingsRepository::class)->set('moodle_enabled', true, 'moodle', 'boolean');
        app(SettingsRepository::class)->set('moodle_internal_url', 'http://out-edge', 'moodle', 'string');
        app(SettingsRepository::class)->set('moodle_ws_token', 'test-ws-token', 'moodle', 'string', true);

        Http::fake([
            '*' => Http::response([['id' => 44, 'name' => 'Digital Governance']], 200),
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
        $instructor = $this->makeInstructor();
        $student = $this->makeStudent();

        $category = CourseCategory::create([
            'name' => 'Digital Governance ' . uniqid(),
            'slug' => 'digital-gov-' . uniqid(),
            'is_active' => true,
            'display_order' => 1,
        ]);

        // Category engine sync endpoint
        $this->actingAs($admin)
            ->postJson(route('admin.course-categories.sync-engine'))
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $category->refresh();
        $this->assertSame(44, (int) $category->moodle_category_id);

        $this->actingAs($admin)->get(route('admin.course-categories.index'))
            ->assertStatus(200)
            ->assertSee('Sync Academic Engine', false)
            ->assertSee('Synced', false);

        // Course with legacy YouTube URL + intro_video stored locally
        $course = Course::create([
            'instructor_id' => $instructor->id,
            'course_category_id' => $category->id,
            'title' => 'Native Player Alignment ' . uniqid(),
            'status' => 'published',
            'pricing_model' => 'free',
            'visibility' => 'public',
            'intro_video' => 'courses/videos/intro/sample.mp4',
            'intro_video_disk' => 'public',
        ]);
        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'Module 1', 'order' => 0]);
        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Legacy Embedded Blocked Lesson',
            'video_type' => 'url',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_preview' => true,
            'order' => 0,
        ]);
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approved',
            'delivery_mode' => 'online',
            'enrolled_at' => now(),
        ]);

        // Admin index, create, edit, show, sync-engine
        $this->actingAs($admin)->get(route('admin.courses.index'))
            ->assertStatus(200)
            ->assertSee($course->title, false)
            ->assertSee('Sync Academic Engine & Media', false);

        $this->actingAs($admin)->get(route('admin.courses.create'))
            ->assertStatus(200)
            ->assertDontSee('youtubePlaylistUrl', false)
            ->assertSee('admin/question-banks/list-json', false);

        $this->actingAs($admin)->get(route('admin.courses.edit', $course->id))
            ->assertStatus(200)
            ->assertSee('OUT SCLMS Sovereign Media', false)
            ->assertDontSee('importYoutubeBtn', false);

        $this->actingAs($admin)->get(route('admin.courses.show', $course->id))
            ->assertStatus(200)
            ->assertSee('OUT SCLMS OVERVIEW PLAYER', false);

        Queue::fake();
        $this->actingAs($admin)
            ->postJson(route('admin.courses.sync-engine', $course->id))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'course_id' => $course->id]);
        Queue::assertPushed(SyncCourseToEngineJob::class);

        // Student course access + public course details must never leak youtube/vimeo embeds
        $this->actingAs($student)->get(route('student.courses.access', $course->id))
            ->assertStatus(200)
            ->assertDontSee('youtube.com/embed', false)
            ->assertDontSee('player.vimeo.com', false)
            ->assertDontSee('YouTube Player', false);

        $this->get(route('courses.show', $course->id))
            ->assertStatus(200)
            ->assertSee('OUT SCLMS', false)
            ->assertDontSee('fa-brands fa-youtube', false);
    }

    public function test_certificate_download_succeeds_and_universal_moodle_discovery_apis_work(): void
    {
        app(SettingsRepository::class)->set('moodle_enabled', true, 'moodle', 'boolean');
        app(SettingsRepository::class)->set('moodle_internal_url', 'http://out-edge:8089', 'moodle', 'string');
        app(SettingsRepository::class)->set('moodle_ws_token', 'test-ws-token', 'moodle', 'string', true);

        Http::fake([
            '*' => Http::response([
                'release' => '4.5.17 — OUT SCLMS Moodle',
                'version' => '2024100717',
                'features' => ['webservices' => 1, 'badges' => 1, 'competencies' => 1, 'analytics' => 1, 'objectfs_rustfs' => 1, 'h5p_libraries' => 36, 'courses' => 10, 'questions' => 45],
                'plugins' => [['type' => 'mod', 'name' => 'customcert', 'component' => 'mod_customcert', 'displayname' => 'Custom certificate', 'version' => '2024042230', 'release' => '4.4.18', 'enabled' => 1, 'is_standard' => 0]],
                'h5p_libraries' => [['id' => 1, 'machinename' => 'H5P.Crossword', 'title' => 'Crossword', 'version' => '0.5']],
                'ws_functions' => [['name' => 'local_outsso_get_system_inventory', 'component' => 'local_outsso']],
                'items' => [['id' => 1, 'name' => 'DevOps Puzzle', 'contenttype' => 'contenttype_h5p', 'contextid' => 1, 'timemodified' => time()]],
                'total' => 1,
            ], 200),
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
        $instructor = $this->makeInstructor();
        $student = $this->makeStudent();

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Certificate PDF & Universal API Course ' . uniqid(),
            'status' => 'published',
            'pricing_model' => 'free',
            'visibility' => 'public',
        ]);
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_COMPLETED,
            'certificate_status' => 'issued',
            'certificate_serial' => 'OUT-CERT-2026-000999',
            'delivery_mode' => 'online',
            'enrolled_at' => now(),
        ]);

        // Ensure certificate PDF download works cleanly without Unknown column 'certificate_number' 500
        $certRes = $this->actingAs($student)->get(route('student.courses.certificate.download', $course->id));
        $certRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $certRes->headers->get('content-type'));

        // Admin Ecosystem Inventory & Content Bank & Future-Proof Dynamic WS Proxy APIs
        $this->actingAs($admin)->getJson('/api/ecosystem/moodle/inventory')
            ->assertStatus(200)
            ->assertJson(['success' => true, 'release' => '4.5.17 — OUT SCLMS Moodle']);

        $this->actingAs($admin)->getJson('/api/ecosystem/moodle/contentbank')
            ->assertStatus(200)
            ->assertJson(['success' => true, 'total' => 1]);

        $this->actingAs($admin)->postJson('/api/ecosystem/moodle/call', [
            'wsfunction' => 'core_webservice_get_site_info',
            'params' => [],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($admin)->get(route('admin.settings.ecosystem'))
            ->assertStatus(200)
            ->assertSee('Academic Engine Plugins, Capabilities', false);
    }

    public function test_unified_stage1_stage2_stage3_course_builder_and_native_student_tools(): void
    {
        Queue::fake();

        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => 'sk-wolinet-stage-test',
            'wolinet_ai_model' => 'Wolinet Max',
            'wolinet_knowledge_id' => '',
        ], 'ai', 'array', true);

        Http::fake([
            'https://example.org/*' => Http::response('Cloud engineering syllabus notes', 200),
            'https://lango.wolinet.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'model' => 'Wolinet Max',
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'suggestions' => [
                                    ['label' => '4-Week Bootcamp', 'badge' => 'Bootcamp', 'prompt' => 'Build an Applied Cloud Engineering 4-week bootcamp with labs and capstone.'],
                                    ['label' => 'Academic Track', 'badge' => 'University', 'prompt' => 'Build an Applied Cloud Engineering academic course with progressive unlock checks.'],
                                    ['label' => 'Certification', 'badge' => 'Career', 'prompt' => 'Build an Applied Cloud Engineering certification track with quizzes and labs.'],
                                ],
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'model' => 'Wolinet Max',
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'title' => 'Applied Cloud Engineering',
                                'subtitle' => 'Container orchestration, observability, and distributed architecture.',
                                'description' => '<h2>Overview</h2><p>Applied Cloud Engineering curriculum with Kubernetes and IaC labs.</p>',
                                'difficulty' => 'intermediate',
                                'duration_label' => '4 Weeks • Self-Paced',
                                'outcomes' => ['Deploy scalable cloud clusters', 'Automate infrastructure pipelines'],
                                'requirements' => ['Basic Linux command line knowledge'],
                                'seo_title' => 'Applied Cloud Engineering',
                                'seo_description' => 'Learn applied cloud engineering with hands-on labs.',
                                'seo_tags' => 'cloud, kubernetes, devops',
                                'faqs' => [['question' => 'Who should enroll?', 'answer' => 'Software engineers and cloud learners.']],
                                'topics' => [
                                    [
                                        'title' => 'Module 1: Cloud Foundations',
                                        'description' => 'Containers and networking basics.',
                                        'xp_points' => 40,
                                        'unlock_after_previous' => false,
                                        'unlock_min_score' => 0,
                                        'lessons' => [
                                            ['title' => 'Container Runtime Internals', 'lesson_type' => 'rich_page', 'duration_minutes' => 15, 'is_preview' => true, 'content_text' => '<p>Linux namespaces and cgroups.</p>'],
                                        ],
                                        'quizzes' => [
                                            [
                                                'title' => 'Module 1 Checkpoint Quiz',
                                                'description' => 'Verify container basics.',
                                                'passing_score' => 70,
                                                'time_limit' => 15,
                                                'questions' => [
                                                    ['question' => 'Which Linux primitive isolates process trees?', 'type' => 'multiple-choice', 'options' => ['PID Namespace', 'BIOS', 'SMTP', 'DHCP'], 'correct_answer' => 0],
                                                ],
                                            ],
                                        ],
                                        'assignments' => [
                                            ['title' => 'Container Lab Report', 'description' => 'Document multi-stage Docker build.', 'instructions' => 'Submit build summary.'],
                                        ],
                                    ],
                                    [
                                        'title' => 'Module 2: Kubernetes & Observability',
                                        'description' => 'Orchestration and telemetry.',
                                        'xp_points' => 60,
                                        'unlock_after_previous' => true,
                                        'unlock_min_score' => 70,
                                        'lessons' => [
                                            ['title' => 'Deployments & Readiness Probes', 'lesson_type' => 'rich_page', 'duration_minutes' => 20, 'is_preview' => false, 'content_text' => '<p>Rolling updates and health probes.</p>'],
                                        ],
                                        'quizzes' => [],
                                        'assignments' => [],
                                    ],
                                ],
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'model' => 'Wolinet Max',
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'tags' => 'cloud, kubernetes, observability',
                                'seo_title' => 'Applied Cloud Engineering | OUT SCLMS',
                                'seo_description' => 'Master container orchestration and telemetry.',
                                'seo_tags' => 'cloud, kubernetes, devops',
                                'requirements' => ['Basic Linux CLI', 'Git workflow', 'Container basics'],
                                'objectives' => ['Design cluster topologies', 'Configure CI/CD', 'Monitor latency', 'Automate IaC', 'Secure workloads'],
                                'faqs' => [['question' => 'Is there a capstone?', 'answer' => 'Yes, rubric-graded cluster deployment.']],
                            ]),
                        ],
                    ]],
                ], 200),
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
        $student = $this->makeStudent();

        // 1. Stage 1 Prompt Suggestion Engine returns 3 tailored Bootstrap pills
        $suggestRes = $this->actingAs($admin)->postJson('/admin/api/ai/suggest-prompts', [
            'title' => 'Applied Cloud Engineering',
            'difficulty' => 'intermediate',
        ]);
        $suggestRes->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(3, 'suggestions');

        // 2. Unified One-Prompt Course Creation Action persists full curriculum, rules & metadata and queues silent sync
        $createRes = $this->actingAs($admin)->postJson(route('admin.courses.ai-create'), [
            'prompt' => 'Build an Applied Cloud Engineering course with labs, interactive flashcards, and capstone rubric',
            'reference_url' => 'https://example.org/syllabus',
            'delivery_mode' => 'online',
            'pricing_model' => 'free',
            'status' => 'published',
        ]);
        $createRes->assertStatus(201)->assertJson(['success' => true]);
        $courseId = (int) $createRes->json('course_id');
        $course = Course::with(['topics.lessons', 'topics.quizzes', 'topics.assignments'])->findOrFail($courseId);
        Queue::assertPushed(SyncCourseToEngineJob::class);

        // 3. Stage 1/2/3 Course Builder renders unified card + native modals + zero Moodle leakage
        $editRes = $this->actingAs($admin)->get(route('admin.courses.edit', $course->id));
        $editRes->assertStatus(200)
            ->assertSee('AI Course Builder (One-Prompt Full Course Draft)', false)
            ->assertSee('richLessonModal', false)
            ->assertSee('interactiveActivityModal', false)
            ->assertSee('rulesCompletionModal', false)
            ->assertSee('AI Auto-Fill Tags, SEO, FAQs', false)
            ->assertDontSee('aiStudioModal', false)
            ->assertDontSee('aiMultimodalModal', false)
            ->assertDontSee('pluginfile.php', false);

        // 4. Stage 3 Additional Settings AI bundle endpoint returns SEO, FAQs, requirements, objectives
        $bundleRes = $this->actingAs($admin)->postJson(route('admin.courses.ai-studio'), [
            'mode' => 'additional_bundle',
            'prompt' => 'Applied Cloud Engineering',
            'course_title' => $course->title,
        ]);
        $bundleRes->assertStatus(200)
            ->assertJson(['success' => true, 'mode' => 'additional_bundle'])
            ->assertJsonStructure(['data' => ['tags', 'seo_title', 'seo_description', 'seo_tags', 'requirements', 'objectives', 'faqs']]);

        // 5. Verify native interactive flashcards + rubric + conditional module unlock + gradebook tab for students
        $t1 = $course->topics->sortBy('order')->values()->get(0);
        $t2 = $course->topics->sortBy('order')->values()->get(1);
        $this->assertNotNull($t1);
        $this->assertNotNull($t2);

        $flashLesson = Lesson::create([
            'course_topic_id' => $t1->id,
            'title' => 'Cloud Architecture Flashcards',
            'lesson_type' => 'interactive',
            'video_type' => 'interactive',
            'interactive_config' => [
                'activity_type' => 'flashcards',
                'cards' => [['front' => 'VPC', 'back' => 'Virtual Private Cloud']],
            ],
            'completion_rule' => 'min_score',
            'xp_points' => 25,
            'duration' => 5,
            'order' => -1,
        ]);

        // Gate Module 2 behind completing Module 1 with >= 70% quiz pass
        $t2->update(['unlock_rule' => ['type' => 'previous_topic', 'min_score' => 70]]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_APPROVED,
            'delivery_mode' => 'online',
            'enrolled_at' => now(),
        ]);

        $accessRes = $this->actingAs($student)->get(route('student.courses.access', [
            'courseId' => $course->id,
            'item_type' => 'lesson',
            'item_id' => $flashLesson->id,
        ]));
        $accessRes->assertStatus(200)
            ->assertSee('FLASHCARDS', false)
            ->assertSee('Virtual Private Cloud', false)
            ->assertSee('Gradebook & XP', false)
            ->assertSee('Unified Course Gradebook', false)
            ->assertDontSee('pluginfile.php', false);

        // Module 2 lesson should remain locked before Module 1 quiz passes >= 70%
        $t2Lesson = $t2->lessons->first();
        if ($t2Lesson) {
            $lockedRes = $this->actingAs($student)->postJson(route('student.courses.lesson.load', $course->id), [
                'lesson_id' => $t2Lesson->id,
            ]);
            $lockedRes->assertStatus(403);
        }
    }

    public function test_course_builder_edit_media_rollback_redirect_searchable_pickers_and_quiz_correct_answer_normalization(): void
    {
        Queue::fake();
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin Builder',
            'email' => 'admin-builder-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_approved' => true,
        ]);
        $instructor = $this->makeInstructor();

        Storage::disk('public')->put('courses/images/test-cover.jpg', 'fake-image-bytes');
        Storage::disk('public')->put('courses/videos/sovereign/fallback-intro.mp4', 'fake-video-bytes');

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Edit Rollback & Media Test Course',
            'slug' => 'edit-rollback-' . uniqid(),
            'description' => '<p>Overview</p>',
            'featured_image' => 'courses/images/test-cover.jpg',
            'intro_video' => 'courses/videos/sovereign/fallback-intro.mp4',
            'intro_video_disk' => 'rustfs_media',
            'visibility' => 'public',
            'pricing_model' => 'paid',
            'price_currency' => 'TZS',
            'regular_price' => 250000,
            'status' => 'published',
        ]);

        // 1. Edit view loads FA6 CSS, searchable pickers, coursesIndex route, and existing featured_image + intro_video previews
        $editRes = $this->actingAs($admin)->get(route('admin.courses.edit', $course->id));
        $editRes->assertStatus(200)
            ->assertSee('front/css/all.min.css', false)
            ->assertSee('lms-searchable-select', false)
            ->assertSee('coursesIndex:', false)
            ->assertSee('courses/images/test-cover.jpg', false)
            ->assertSee('fallback-intro.mp4', false);

        // 2. /api/video/stream falls back cleanly to public disk when rustfs_media does not hold the seeded file
        $streamRes = $this->get('/api/video/stream?path=' . urlencode('courses/videos/sovereign/fallback-intro.mp4') . '&disk=rustfs_media');
        $streamRes->assertStatus(200);

        // 3. Updating course with negative (-1) quiz question correct_answer normalizes cleanly and returns admin redirect URL while preserving media
        $updateRes = $this->actingAs($admin)->putJson(route('admin.courses.update', $course->id), [
            'title' => 'Edit Rollback & Media Test Course Updated',
            'description' => '<p>Updated</p>',
            'visibility' => 'public',
            'pricing_model' => 'paid',
            'price_currency' => 'TZS',
            'regular_price' => 250000,
            'status' => 'published',
            'instructor_id' => $instructor->id,
            'topics' => [
                [
                    'title' => 'Module 1',
                    'quizzes' => [
                        [
                            'title' => 'Module Quiz',
                            'passing_score' => 70,
                            'questions' => [
                                [
                                    'question' => 'Explain CI/CD briefly',
                                    'type' => 'short-answer',
                                    'options' => [],
                                    'correct_answer' => -1,
                                    'correct_answer_text' => 'Continuous integration and delivery',
                                    'marks' => 2,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $updateRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'redirect_url' => route('admin.courses.index'),
                'course' => [
                    'id' => $course->id,
                    'url' => route('admin.courses.index'),
                ],
            ]);

        $course->refresh();
        $this->assertSame('courses/images/test-cover.jpg', $course->featured_image);
        $this->assertSame('courses/videos/sovereign/fallback-intro.mp4', $course->intro_video);

        $savedQuestion = QuizQuestion::whereHas('quiz.topic', fn ($q) => $q->where('course_id', $course->id))->first();
        $this->assertNotNull($savedQuestion);
        $this->assertGreaterThanOrEqual(0, $savedQuestion->correct_answer);
    }

    public function test_subcategories_languages_bundles_native_player_and_free_checkout_redirect(): void
    {
        Queue::fake();
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin Taxonomy',
            'email' => 'admin-tax-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_approved' => true,
        ]);
        $student = $this->makeStudent();

        $parentCat = \App\Models\CourseCategory::create([
            'name' => 'Cloud Engineering ' . uniqid(),
            'slug' => 'cloud-eng-' . uniqid(),
            'is_active' => true,
        ]);
        $subCat = \App\Models\CourseCategory::create([
            'parent_id' => $parentCat->id,
            'name' => 'Kubernetes Tracks ' . uniqid(),
            'slug' => 'k8s-tracks-' . uniqid(),
            'is_active' => true,
        ]);
        $lang = \App\Models\CourseLanguage::create([
            'name' => 'English ' . uniqid(),
            'code' => 'en-' . substr(uniqid(), -4),
            'native_name' => 'English',
            'is_active' => true,
        ]);

        // 1. API exposes nested subcategories & languages
        $this->getJson('/api/categories')
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->getJson('/api/categories/' . $parentCat->id . '/subcategories')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $subCat->id, 'name' => $subCat->name]);
        $this->getJson('/api/languages')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $lang->id]);

        // 2. Course Builder create/edit includes Category, Subcategory, Language
        $this->actingAs($admin)->get(route('admin.courses.create'))
            ->assertStatus(200)
            ->assertSee('aiCourseCategoryId', false)
            ->assertSee('aiCourseSubcategoryId', false)
            ->assertSee('aiCourseLanguageId', false);

        // 3. Create published free course in subcategory & test public view + embed + admin show + checkout
        $course1 = Course::create([
            'instructor_id' => $admin->id,
            'course_category_id' => $parentCat->id,
            'course_subcategory_id' => $subCat->id,
            'course_language_id' => $lang->id,
            'category' => $parentCat->name,
            'language' => $lang->name,
            'title' => 'Free Sovereign Cloud Bootcamp',
            'slug' => 'free-cloud-' . uniqid(),
            'description' => '<p>Full syllabus</p>',
            'intro_video' => 'courses/videos/sovereign/demo.mp4',
            'intro_video_disk' => 'public',
            'status' => 'published',
            'visibility' => 'public',
            'pricing_model' => 'free',
        ]);
        $course2 = Course::create([
            'instructor_id' => $admin->id,
            'course_category_id' => $parentCat->id,
            'title' => 'Companion DevOps Lab',
            'slug' => 'companion-devops-' . uniqid(),
            'status' => 'published',
            'visibility' => 'public',
            'pricing_model' => 'paid',
            'regular_price' => 100000,
        ]);

        // Course catalog cards render clean thumbnails without overlaid badge noise & include inline player
        $this->get(route('courses', ['subcategory' => $subCat->id]))
            ->assertStatus(200)
            ->assertSee('course-card-player.js', false)
            ->assertSee('lmsout-card-play-btn', false)
            ->assertDontSee('class="lmsout-catalog-card__badges-tl"', false)
            ->assertDontSee('class="lmsout-catalog-card__badges-tr"', false);

        // Public course page renders clean clickable poster + inline mobile-safe player (zero duplicate preview modals)
        $this->get(route('courses.show', $course1->id))
            ->assertStatus(200)
            ->assertSee('outSovereignPlayerShell', false)
            ->assertSee('outPlayerPosterOverlay', false)
            ->assertSee('webkit-playsinline', false)
            ->assertSee('x5-playsinline="true"', false)
            ->assertSee('x5-video-player-type="h5"', false)
            ->assertSee('OUT SCLMS', false)
            ->assertSee('outQualitySelect', false)
            ->assertSee('outShareDrawer', false)
            ->assertSee('outEmbedDrawer', false)
            ->assertDontSee('Play Course Overview', false)
            ->assertDontSee('lessonVideoModal', false)
            ->assertDontSee('introVideoModal', false);

        // Native embed route renders clean video frame without top title bar clutter
        $this->get(route('courses.embed', $course1->id))
            ->assertStatus(200)
            ->assertSee('outSovereignPlayerShell', false)
            ->assertSee('webkit-playsinline', false)
            ->assertSee('OUT SCLMS', false)
            ->assertDontSee('<div class="out-player-topbar">', false);

        // Admin course show renders curriculum filter & KPI cards; admin pending courses returns 200
        $this->actingAs($admin)->get(route('admin.courses.show', $course1->id))
            ->assertStatus(200)
            ->assertSee('adminCurriculumSearch', false)
            ->assertSee($subCat->name, false);

        $this->actingAs($admin)->get(route('admin.courses.pending'))
            ->assertStatus(200);

        // Free course checkout redirects cleanly to student.courses.access (no 500 RouteNotFoundException)
        $checkoutRes = $this->actingAs($student)->get(route('courses.checkout', $course1->id));
        $checkoutRes->assertRedirect(route('student.courses.access', $course1->id));

        // 4. Bundle AI Draft + Store with Category, Language, RustFS media
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => 'sk-wolinet-bundle-test',
            'wolinet_ai_model' => 'Wolinet Max',
            'wolinet_knowledge_id' => '',
        ], 'ai', 'array', true);

        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'model' => 'Wolinet Max',
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'tags' => 'cloud, devops, bootcamp',
                                'seo_title' => 'Cloud & DevOps Career Specialization Bundle',
                                'seo_description' => 'Combine cloud architecture and DevOps automation labs into one cohesive program.',
                                'seo_tags' => 'cloud, devops, containers',
                                'requirements' => ['Basic Linux', 'CLI', 'Networking'],
                                'objectives' => ['Deploy', 'Automate', 'Monitor', 'Scale', 'Secure'],
                                'faqs' => [['question' => 'Included?', 'answer' => 'All listed courses.']],
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'model' => 'Wolinet Max',
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'tags' => 'instructor, cloud, career',
                                'seo_title' => 'Instructor Career Pack — Cloud Track',
                                'seo_description' => 'Guided multi-course path with practical cloud assessments.',
                                'seo_tags' => 'cloud, career, labs',
                                'requirements' => ['Basic Linux', 'CLI', 'Git'],
                                'objectives' => ['Build', 'Test', 'Deploy', 'Audit', 'Deliver'],
                                'faqs' => [['question' => 'Certificate?', 'answer' => 'Included on completion.']],
                            ]),
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($admin)->postJson(route('admin.bundles.ai-draft'), [
            'course_ids' => [$course1->id, $course2->id],
            'prompt' => 'Cloud specialization bundle',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $bundleStoreRes = $this->actingAs($admin)->post(route('admin.bundles.store'), [
            'title' => 'Cloud & DevOps Mastery Track',
            'description' => 'Complete multi-course bundle.',
            'price' => 75000,
            'courses' => [$course1->id, $course2->id],
            'course_category_id' => $parentCat->id,
            'course_language_id' => $lang->id,
            'seo_title' => 'Cloud Mastery Bundle',
            'seo_tags' => 'cloud, devops',
            'status' => 'active',
        ]);
        $bundleStoreRes->assertRedirect(route('admin.bundles.index'));

        $createdBundle = \App\Models\Bundle::latest('id')->firstOrFail();
        $this->get(route('bundles.show', $createdBundle->id))
            ->assertStatus(200)
            ->assertSee('bundleDetailsWorkspace', false)
            ->assertSee('outBundlePlayerShell', false)
            ->assertDontSee('lessonVideoModal', false);

        $instructor = User::create([
            'name' => 'Bundle Instructor',
            'email' => 'inst-bundle-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'role' => 'instructor',
            'is_approved' => true,
        ]);
        $this->actingAs($instructor)->get(route('instructor.bundles.create'))
            ->assertStatus(200)
            ->assertSee('instBundleAiBtn', false);
        $this->actingAs($instructor)->postJson(route('instructor.bundles.ai-draft'), [
            'course_ids' => [$course1->id, $course2->id],
            'prompt' => 'Instructor Career Pack',
        ])->assertStatus(200)->assertJson(['success' => true]);
    }
}
