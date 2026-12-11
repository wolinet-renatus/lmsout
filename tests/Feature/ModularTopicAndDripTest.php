<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\PaymentGatewaySetting;
use App\Models\User;
use Database\Seeders\PaymentGatewaySettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ModularTopicAndDripTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_builder_persists_modular_topic_pricing_and_drip_schedule(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true]);

        $response = $this->actingAs($admin)->postJson(route('admin.courses.store'), [
            'title' => 'Modular Micro-Learning Course',
            'visibility' => 'public',
            'pricing_model' => 'paid',
            'regular_price' => 50000,
            'status' => 'published',
            'topics' => [
                [
                    'title' => 'Module 1: Free Foundations',
                    'is_free' => '1',
                    'price' => 0,
                    'order' => 0,
                    'lessons' => [
                        [
                            'title' => 'Free Lesson 1',
                            'video_type' => 'rich_page',
                            'content_text' => '<p>Welcome</p>',
                            'is_free' => '1',
                            'order' => 0,
                        ],
                    ],
                ],
                [
                    'title' => 'Module 2: Paid Mastery',
                    'is_free' => '0',
                    'price' => 15000,
                    'drip_days' => 7,
                    'order' => 1,
                    'lessons' => [
                        [
                            'title' => 'Paid Lesson 1',
                            'video_type' => 'rich_page',
                            'content_text' => '<p>Deep dive</p>',
                            'drip_days' => 3,
                            'order' => 0,
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $freeTopic = CourseTopic::where('title', 'Module 1: Free Foundations')->firstOrFail();
        $this->assertTrue((bool) $freeTopic->is_free);
        $this->assertEquals(0.0, (float) $freeTopic->price);

        $paidTopic = CourseTopic::where('title', 'Module 2: Paid Mastery')->firstOrFail();
        $this->assertFalse((bool) $paidTopic->is_free);
        $this->assertEquals(15000.0, (float) $paidTopic->price);
        $this->assertSame(7, (int) $paidTopic->drip_days);

        $paidLesson = Lesson::where('title', 'Paid Lesson 1')->firstOrFail();
        $this->assertSame(3, (int) $paidLesson->drip_days);
    }

    public function test_topic_checkout_enrolls_free_topic_and_renders_tanqr_for_paid_topic(): void
    {
        $this->seed(PaymentGatewaySettingSeeder::class);
        PaymentGatewaySetting::where('identifier', 'paypal')->update(['is_enabled' => false]);

        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true]);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Modular Economics',
            'visibility' => 'public',
            'pricing_model' => 'paid',
            'regular_price' => 60000,
            'delivery_mode' => 'online',
            'status' => 'published',
        ]);

        $freeTopic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Free Intro Module',
            'is_free' => true,
            'price' => 0,
            'order' => 0,
        ]);

        $paidTopic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Advanced Econometrics',
            'is_free' => false,
            'price' => 20000,
            'order' => 1,
        ]);

        // Free topic enrolls immediately with course_topic_id
        $this->actingAs($student)
            ->get(route('courses.checkout', ['id' => $course->id, 'topic_id' => $freeTopic->id]))
            ->assertRedirect(route('student.courses.access', $course->id));

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_topic_id' => $freeTopic->id,
            'status' => Enrollment::STATUS_APPROVED,
        ]);

        // Paid topic checkout renders IEMT OPEN UNIVERSITY bank transfer and hides disabled PayPal + retired Stripe/Flutterwave gateways
        $this->actingAs($student)
            ->get(route('courses.checkout', ['id' => $course->id, 'topic_id' => $paidTopic->id]))
            ->assertOk()
            ->assertSee('IEMT OPEN UNIVERSITY')
            ->assertSee('BANK TRANSFER')
            ->assertDontSee('value="paypal"', false)
            ->assertDontSee('value="stripe"', false)
            ->assertDontSee('value="flutterwave"', false);

        // Disabled gateway is rejected server-side
        $this->actingAs($student)
            ->postJson(route('courses.checkout.process', ['id' => $course->id]), [
                'course_topic_id' => $paidTopic->id,
                'payment_method' => 'paypal',
            ])
            ->assertStatus(422);

        // TANQR PDF downloads cleanly
        $this->actingAs($student)
            ->get(route('payment.tanqr.download'))
            ->assertOk();
    }

    public function test_student_player_navigates_smoothly_into_locked_paid_topic_and_enforces_drip(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true]);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Drip & Modular Course',
            'visibility' => 'public',
            'pricing_model' => 'paid',
            'regular_price' => 45000,
            'status' => 'published',
        ]);

        $topic1 = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1',
            'is_free' => true,
            'price' => 0,
            'order' => 0,
        ]);
        $lesson1 = Lesson::create([
            'course_topic_id' => $topic1->id,
            'title' => 'Unlocked Lesson',
            'lesson_type' => 'rich_page',
            'video_type' => 'rich_page',
            'content_text' => '<p>Open content</p>',
            'order' => 0,
        ]);

        $topic2 = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 2 Paid',
            'is_free' => false,
            'price' => 12000,
            'order' => 1,
        ]);
        $lesson2 = Lesson::create([
            'course_topic_id' => $topic2->id,
            'title' => 'Locked Paid Lesson',
            'lesson_type' => 'rich_page',
            'video_type' => 'rich_page',
            'content_text' => '<p>Secret</p>',
            'order' => 0,
        ]);

        $topic3 = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 3 Dripped',
            'is_free' => true,
            'price' => 0,
            'drip_days' => 14,
            'order' => 2,
        ]);
        $lesson3 = Lesson::create([
            'course_topic_id' => $topic3->id,
            'title' => 'Future Drip Lesson',
            'lesson_type' => 'rich_page',
            'video_type' => 'rich_page',
            'content_text' => '<p>Future</p>',
            'order' => 0,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_topic_id' => $topic1->id,
            'status' => Enrollment::STATUS_APPROVED,
            'enrolled_at' => now(),
        ]);

        // Next from lesson1 smoothly returns lesson2 instead of failing 403
        $this->actingAs($student)
            ->getJson(route('student.courses.item.next', ['courseId' => $course->id, 'itemId' => $lesson1->id, 'type' => 'lesson']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item_id', $lesson2->id);

        // Loading locked paid lesson returns HTTP 200 with interactive unlock card
        $this->actingAs($student)
            ->postJson(route('student.courses.lesson.load', ['courseId' => $course->id]), [
                'course_id' => $course->id,
                'lesson_id' => $lesson2->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('locked', true)
            ->assertJsonPath('lock_reason', 'paid_topic');

        // Loading dripped lesson returns HTTP 200 with drip schedule lock card
        $this->actingAs($student)
            ->postJson(route('student.courses.lesson.load', ['courseId' => $course->id]), [
                'course_id' => $course->id,
                'lesson_id' => $lesson3->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('locked', true)
            ->assertJsonPath('lock_reason', 'drip');
    }
}
