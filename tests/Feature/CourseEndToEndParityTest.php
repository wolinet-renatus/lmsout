<?php

namespace Tests\Feature;

use App\Jobs\SyncCourseToEngineJob;
use App\Jobs\TranscodeLessonVideoToHlsJob;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseFaq;
use App\Models\CourseTopic;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CourseEndToEndParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_lesson_video_stream_falls_back_cleanly_to_bundled_sovereign_media(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Sovereign Stream Course',
            'visibility' => 'public',
            'pricing_model' => 'free',
            'status' => 'published',
        ]);
        $topic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1',
            'order' => 0,
        ]);
        $lesson = Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Overview Video',
            'video_type' => 'rustfs',
            'video_path' => 'courses/videos/sovereign/lmsout-overview.mp4',
            'storage_disk' => 'rustfs_media',
            'order' => 0,
        ]);

        $signedUrl = URL::temporarySignedRoute('api.video.stream.signed', now()->addMinutes(30), ['lesson' => $lesson->id]);

        $response = $this->get($signedUrl);
        $response->assertOk();
    }

    public function test_course_builder_store_dispatches_hls_for_preuploaded_video_and_preserves_matching_pairs(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true]);

        $payload = [
            'title' => 'Full Parity Builder Course',
            'description' => '<p>Complete end-to-end test course.</p>',
            'visibility' => 'public',
            'pricing_model' => 'free',
            'sale_price' => null,
            'status' => 'published',
            'topics' => [
                [
                    'title' => 'Week 1',
                    'order' => 0,
                    'lessons' => [
                        [
                            'title' => 'Pre-uploaded Lecture',
                            'video_type' => 'rustfs',
                            'video_path' => 'courses/videos/lessons/sample.mp4',
                            'storage_disk' => 'rustfs_media',
                            'completion_rule' => 'view',
                            'order' => 0,
                        ],
                    ],
                    'quizzes' => [
                        [
                            'title' => 'Matching Check',
                            'passing_score' => 60,
                            'max_attempts' => 2,
                            'completion_rule' => 'pass_grade',
                            'order' => 0,
                            'questions' => [
                                [
                                    'question' => 'Match each layer',
                                    'type' => 'matching',
                                    'options' => [
                                        json_encode(['prompt' => 'Storage', 'match' => 'OUT RustFS']),
                                        json_encode(['prompt' => 'Engine', 'match' => 'OUT Moodle']),
                                    ],
                                    'correct_answer' => 0,
                                    'marks' => 2,
                                    'order' => 0,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->actingAs($admin)
            ->postJson(route('admin.courses.store'), $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('course.status', 'published');

        $lesson = Lesson::firstOrFail();
        $this->assertSame('courses/videos/lessons/sample.mp4', $lesson->video_path);
        $this->assertSame('pending', $lesson->hls_status);

        Queue::assertPushed(TranscodeLessonVideoToHlsJob::class, fn ($job) => $job->lessonId === $lesson->id);
        Queue::assertPushed(SyncCourseToEngineJob::class);

        $question = QuizQuestion::firstOrFail();
        $this->assertIsArray($question->options);
        $this->assertSame('Storage', $question->options[0]['prompt'] ?? null);
        $this->assertSame('OUT RustFS', $question->options[0]['match'] ?? null);
    }

    public function test_student_course_access_handles_empty_course_and_enforces_quiz_max_attempts(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true]);

        $emptyCourse = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Empty Shell Course',
            'visibility' => 'public',
            'pricing_model' => 'free',
            'status' => 'published',
        ]);
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $emptyCourse->id,
            'status' => Enrollment::STATUS_APPROVED,
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)
            ->get(route('student.courses.access', ['courseId' => $emptyCourse->id]))
            ->assertOk()
            ->assertSee('Course Curriculum Coming Soon');

        $topic = CourseTopic::create(['course_id' => $emptyCourse->id, 'title' => 'Assessments', 'order' => 0]);
        $quiz = Quiz::create([
            'course_topic_id' => $topic->id,
            'title' => 'One-Shot Quiz',
            'passing_score' => 70,
            'max_attempts' => 1,
            'order' => 0,
        ]);
        $q = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Name our vault',
            'type' => 'short-answer',
            'options' => [],
            'correct_answer' => 0,
            'correct_answer_text' => 'RustFS',
            'marks' => 1,
            'order' => 0,
        ]);

        $firstSubmit = $this->actingAs($student)->postJson(
            route('student.courses.quiz.submit', ['courseId' => $emptyCourse->id, 'quizId' => $quiz->id]),
            [
                'quiz_id' => $quiz->id,
                'answers' => [
                    ['question_id' => $q->id, 'answer_text' => 'RustFS'],
                ],
                'time_taken' => 1,
            ]
        );
        $firstSubmit->assertOk()->assertJsonPath('success', true);

        $secondSubmit = $this->actingAs($student)->postJson(
            route('student.courses.quiz.submit', ['courseId' => $emptyCourse->id, 'quizId' => $quiz->id]),
            [
                'quiz_id' => $quiz->id,
                'answers' => [
                    ['question_id' => $q->id, 'answer_text' => 'RustFS'],
                ],
                'time_taken' => 1,
            ]
        );
        $secondSubmit->assertStatus(422);
    }

    public function test_public_course_detail_uses_real_seo_faqs_assignments_and_casts_engine_synced_at(): void
    {
        $instructor = User::factory()->create([
            'role' => 'instructor',
            'is_approved' => true,
            'profile_photo' => 'avatars/tutor.jpg',
        ]);
        $this->assertSame('avatars/tutor.jpg', $instructor->avatar);
        $this->assertStringContainsString('/storage/avatars/tutor.jpg', (string) $instructor->profile_photo_url);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Real Data Course',
            'seo_title' => 'Custom SEO Title For Real Data Course',
            'seo_description' => 'Custom SEO Description',
            'visibility' => 'public',
            'pricing_model' => 'free',
            'status' => 'published',
            'engine_sync_status' => 'synced',
            'engine_synced_at' => now(),
        ]);

        $this->assertInstanceOf(Carbon::class, $course->fresh()->engine_synced_at);

        $topic = CourseTopic::create(['course_id' => $course->id, 'title' => 'Unit 1', 'order' => 0]);
        Assignment::create([
            'course_topic_id' => $topic->id,
            'title' => 'Capstone Lab Report',
            'max_score' => 50,
            'order' => 0,
        ]);
        CourseFaq::create([
            'course_id' => $course->id,
            'question' => 'Is this synced with Sovereign Engine?',
            'answer' => 'Yes, completely real-time.',
            'order' => 0,
        ]);

        $this->get(route('courses.show', ['course' => $course->id]))
            ->assertOk()
            ->assertSee('Capstone Lab Report')
            ->assertSee('Is this synced with Sovereign Engine?')
            ->assertDontSee('Build real-world production projects from scratch');
    }

    public function test_public_instructors_search_filter_and_profile_course_pagination(): void
    {
        $tutorA = User::factory()->create([
            'name' => 'Dr. Amina Juma',
            'role' => 'instructor',
            'is_approved' => true,
            'specialization' => 'Cloud Engineering',
        ]);
        $tutorB = User::factory()->create([
            'name' => 'Prof. Kelvin Mushi',
            'role' => 'instructor',
            'is_approved' => true,
            'specialization' => 'Data Science',
        ]);

        for ($i = 1; $i <= 8; $i++) {
            Course::create([
                'instructor_id' => $tutorA->id,
                'title' => "Cloud Course {$i}",
                'visibility' => 'public',
                'pricing_model' => 'free',
                'status' => 'published',
            ]);
        }

        $this->get(route('instructors.index', ['search' => 'Amina', 'specialization' => 'Cloud Engineering']))
            ->assertOk()
            ->assertSee('Dr. Amina Juma')
            ->assertDontSee('Prof. Kelvin Mushi');

        $this->get(route('instructors.show', ['instructor' => $tutorA->id]))
            ->assertOk()
            ->assertSee('Dr. Amina Juma')
            ->assertSee('8 courses')
            ->assertSee('?page=2');

        $this->get(route('instructors.show', ['instructor' => $tutorA->id, 'page' => 2]))
            ->assertOk()
            ->assertSee('Dr. Amina Juma');
    }
}
