<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GuestEnrollmentAuthRedirectTest extends TestCase
{
    use DatabaseTransactions;

    private function createSampleCourse(): array
    {
        $instructor = User::factory()->create([
            'role' => 'instructor',
            'is_approved' => true,
        ]);

        $course = Course::create([
            'title' => 'Guest Redirect Resume Test Course',
            'instructor_id' => $instructor->id,
            'course_type' => 'academic',
            'delivery_mode' => 'online',
            'pricing_model' => 'paid',
            'regular_price' => 50000,
            'price_currency' => 'TZS',
            'status' => 'published',
            'visibility' => 'public',
            'public_course' => 1,
        ]);

        $topic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1: Paid Module',
            'is_free' => false,
            'price' => 25000,
            'order' => 1,
        ]);

        Lesson::create([
            'course_topic_id' => $topic->id,
            'title' => 'Sub-Topic 1.1: Intro',
            'lesson_type' => 'rich_page',
            'video_type' => 'rich_page',
            'storage_disk' => 'rustfs_media',
            'duration' => '10',
            'is_free' => true,
            'is_preview' => true,
            'order' => 1,
        ]);

        return [$course, $topic];
    }

    public function test_guest_clicking_enroll_resumes_course_access_after_login(): void
    {
        [$course] = $this->createSampleCourse();
        $student = User::factory()->create([
            'role' => 'student',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => now(),
            'force_password_reset' => false,
        ]);

        $targetUrl = route('student.courses.access', $course->id);

        $this->get(route('login', ['redirect' => $targetUrl]))
            ->assertOk()
            ->assertSee('Sign in to continue directly with your selected course enrollment.', false);

        $response = $this->post(route('login'), [
            'email' => $student->email,
            'password' => 'Password123!',
            'redirect' => $targetUrl,
        ]);

        $response->assertRedirect('/student/courses/' . $course->id . '/access');
    }

    public function test_guest_clicking_paid_module_checkout_resumes_exact_topic_checkout_after_login(): void
    {
        [$course, $topic] = $this->createSampleCourse();
        $student = User::factory()->create([
            'role' => 'student',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => now(),
            'force_password_reset' => false,
        ]);

        $checkoutUrl = route('courses.checkout', ['id' => $course->id, 'topic_id' => $topic->id]);

        // Auth middleware redirects guest to login and saves url.intended
        $this->get($checkoutUrl)->assertRedirect(route('login'));

        $response = $this->post(route('login'), [
            'email' => $student->email,
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('/courses/' . $course->id . '/checkout?topic_id=' . $topic->id);
    }

    public function test_guest_switching_to_register_resumes_chosen_course_after_signup(): void
    {
        [$course] = $this->createSampleCourse();
        $targetUrl = route('student.courses.access', $course->id);

        $this->get(route('register', ['redirect' => $targetUrl]))
            ->assertOk()
            ->assertSee('Create your account to continue directly with your selected course enrollment.', false);

        $email = 'fresh_student_' . uniqid() . '@example.com';

        $response = $this->post(route('register'), [
            'first_name' => 'Asha',
            'last_name' => 'Juma',
            'email' => $email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
            'redirect' => $targetUrl,
        ]);

        $response->assertRedirect('/student/courses/' . $course->id . '/access');
    }

    public function test_external_redirect_url_is_rejected_and_falls_back_to_dashboard(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => now(),
            'force_password_reset' => false,
        ]);

        $response = $this->post(route('login'), [
            'email' => $student->email,
            'password' => 'Password123!',
            'redirect' => 'https://evil.example.com/phish',
        ]);

        $response->assertRedirect(route('student.dashboard'));
    }
}
