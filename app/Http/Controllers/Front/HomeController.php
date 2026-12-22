<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Home Controller
 *
 * This controller handles the home page functionality.
 *
 * @package App\Http\Controllers\Front
 * @author Renatus Bernardo
 */
class HomeController extends Controller
{
    /**
     * invoke.
     */
    public function __invoke(): View
    {
        $meta = frontend_meta('home', null, []);

        $stats = [
            'courses' => Course::query()
                ->where('status', 'published')
                ->where('visibility', 'public')
                ->count(),
            'students' => User::query()
                ->where('role', 'student')
                ->count(),
            'instructors' => User::query()
                ->where('role', 'instructor')
                ->where('is_approved', true)
                ->count(),
            'enrollments' => Enrollment::query()
                ->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED])
                ->count(),
            'branches' => \App\Models\Branch::where('is_active', true)->count(),
            'subscribers' => \App\Models\NewsletterSubscriber::count(),
        ];

        $defaultCategoryIcons = [
            'fa-solid fa-graduation-cap',
            'fa-solid fa-palette',
            'fa-solid fa-laptop-code',
            'fa-solid fa-chart-line',
            'fa-solid fa-language',
            'fa-solid fa-microchip',
        ];

        $topCategories = CourseCategory::query()
            ->where('is_active', true)
            ->withCount(['courses' => function ($query) {
                $query->where('status', 'published')
                    ->where('visibility', 'public');
            }])
            ->orderByDesc('courses_count')
            ->take(8)
            ->get()
            ->filter(fn (CourseCategory $c) => $c->courses_count > 0)
            ->values()
            ->map(function (CourseCategory $category, int $index) use ($defaultCategoryIcons) {
                $iconClass = $category->icon;
                if (blank($iconClass)) {
                    $iconClass = $defaultCategoryIcons[$index % count($defaultCategoryIcons)] ?? 'fa-solid fa-book';
                }
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description ?? 'Discover curated courses created by industry experts.',
                    'courses_count' => $category->courses_count,
                    'icon_class' => $iconClass,
                ];
            });

        $transformHomeCourse = function (Course $course) {
            $course->setAttribute('display_image', $this->resolveMedia($course->featured_image, 'storage/courses/images/out-campus-ict.jpg'));
            $course->setAttribute('instructor_avatar', $course->instructor?->profile_photo ? $this->resolveMedia($course->instructor->profile_photo, '') : null);
            $course->setAttribute('display_price', $this->resolvePrice($course));
            $course->setAttribute('is_free', $course->pricing_model === 'free' || $course->getAttribute('display_price') <= 0);
            $course->setAttribute('average_rating', $this->formatRating($course->average_rating) ?? 0.0);
            $course->setAttribute('display_category', $course->categoryRelation?->name ?? $course->category ?? 'General');

            $lessonCount = (int) $course->topics->sum(fn ($t) => $t->lessons->count());
            $totalMins = (int) $course->topics->sum(fn ($t) => $t->lessons->sum(fn ($l) => (int) ($l->duration ?? 0)));
            $course->setAttribute('computed_lessons_count', $lessonCount);
            $course->setAttribute('computed_duration_minutes', $totalMins);

            return $course;
        };

        $featuredCourses = Course::query()
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->with([
                'instructor:id,name,profile_photo',
                'categoryRelation:id,name,slug',
                'defaultBranch:id,name',
                'topics.lessons',
            ])
            ->withAvg('reviews as average_rating', 'rating')
            ->withCount([
                'reviews',
                'enrollments as students_count' => function ($query) {
                    $query->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED]);
                },
            ])
            ->latest()
            ->paginate(6, ['*'], 'featured_page')
            ->withQueryString()
            ->through($transformHomeCourse);

        $popularCourses = Course::query()
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->with([
                'instructor:id,name,profile_photo',
                'categoryRelation:id,name,slug',
                'defaultBranch:id,name',
                'topics.lessons',
            ])
            ->withAvg('reviews as average_rating', 'rating')
            ->withCount([
                'reviews',
                'enrollments as students_count' => function ($query) {
                    $query->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED]);
                },
            ])
            ->orderByDesc('students_count')
            ->latest()
            ->paginate(6, ['*'], 'popular_page')
            ->withQueryString()
            ->through($transformHomeCourse);

        $categoryCourseTabs = $topCategories->take(5)->map(function (array $cat) use ($transformHomeCourse) {
            $catCourses = Course::query()
                ->where('status', 'published')
                ->where('visibility', 'public')
                ->where(function ($q) use ($cat) {
                    $q->where('course_category_id', $cat['id'])
                        ->orWhere('category', $cat['name']);
                })
                ->with([
                    'instructor:id,name,profile_photo',
                    'categoryRelation:id,name,slug',
                    'defaultBranch:id,name',
                    'topics.lessons',
                ])
                ->withAvg('reviews as average_rating', 'rating')
                ->withCount([
                    'reviews',
                    'enrollments as students_count' => function ($query) {
                        $query->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED]);
                    },
                ])
                ->latest()
                ->take(6)
                ->get()
                ->map($transformHomeCourse);

            return [
                'slug' => $cat['slug'] ?: Str::slug($cat['name']),
                'name' => $cat['name'],
                'courses' => $catCourses,
            ];
        })->filter(fn (array $tab) => $tab['courses']->isNotEmpty())->values();

        $featuredInstructors = User::query()
            ->where('role', 'instructor')
            ->where('is_approved', true)
            ->whereHas('courses', function ($query) {
                $query->where('status', 'published')->where('visibility', 'public');
            })
            ->withCount(['courses' => function ($query) {
                $query->where('status', 'published')->where('visibility', 'public');
            }])
            ->with(['courses' => function ($courseQuery) {
                $courseQuery
                    ->where('status', 'published')
                    ->where('visibility', 'public')
                    ->withCount(['enrollments as students_count' => function ($enrollmentQuery) {
                        $enrollmentQuery->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED]);
                    }])
                    ->withAvg('reviews as reviews_avg_rating', 'rating');
            }])
            ->orderByDesc('courses_count')
            ->take(16)
            ->get()
            ->map(function (User $instructor) {
                $students = (int) $instructor->courses->sum('students_count');
                $rating = $this->formatRating($instructor->courses->avg('reviews_avg_rating'));
                $avatar = $instructor->profile_photo ? $this->resolveMedia($instructor->profile_photo, '') : null;

                return [
                    'id' => $instructor->id,
                    'name' => $instructor->name,
                    'headline' => $instructor->specialization ?: ($instructor->instructorProfile?->headline ?? 'Course Instructor'),
                    'avatar' => $avatar ?: null,
                    'courses_count' => (int) $instructor->courses_count,
                    'students_count' => $students,
                    'rating' => $rating,
                ];
            })
            ->sortByDesc('students_count')
            ->values();

        $testimonials = Review::query()
            ->with(['user:id,name,profile_photo', 'course:id,title'])
            ->where('is_approved', true)
            ->whereNotNull('comment')
            ->latest()
            ->take(24)
            ->get()
            ->unique(fn (Review $r) => mb_strtolower(trim((string) $r->comment)))
            ->take(3)
            ->values()
            ->map(function (Review $review) {
                $comment = $review->comment ?? $review->body ?? $review->title ?? '';
                $photo = optional($review->user)->profile_photo;
                return [
                    'rating' => max(1, min(5, (int) ($review->rating ?? 0))),
                    'comment' => Str::limit(strip_tags($comment), 220),
                    'student_name' => optional($review->user)->name ?? 'Learner',
                    'student_avatar' => $photo ? $this->resolveMedia($photo, '') : null,
                    'course_id' => $review->course_id,
                    'course_title' => optional($review->course)->title,
                    'date' => optional($review->created_at)->format('M d, Y'),
                ];
            });

        $featuredBundles = \App\Models\Bundle::where('status', 'active')
            ->where('approval_status', 'approved')
            ->with(['vendor:id,name,profile_photo', 'courses'])
            ->latest()
            ->take(3)
            ->get();

        $heroSettings = frontend_setting('pages.home.hero', []);
        $hero = [
            'preheading' => $heroSettings['preheading'] ?? site_name() . ' • The Open University of Tanzania',
            'heading' => $heroSettings['heading'] ?? 'Unified Short Courses Learning Management System',
            'description' => $heroSettings['description'] ?? 'Explore accredited short courses, interactive self-paced modules, practical workshops, and QR-verified certificates.',
            'cta_url' => $heroSettings['cta_url'] ?? route('courses'),
            'cta_label' => $heroSettings['cta_label'] ?? 'Browse Courses',
        ];

        $testimonialSettings = frontend_setting('pages.home.testimonial', []);
        $instructorSettings = frontend_setting('pages.home.instructors', []);
        $newsletterSettings = frontend_setting('pages.home.newsletter', []);
        $aboutSettings = frontend_setting('pages.home.about', []);
        $discountSettings = frontend_setting('pages.home.discount', []);
        $featureSettings = frontend_setting('pages.home.features', []);
        $ctaSettings = frontend_setting('pages.home.cta', []);

        $themeService = app(\App\Services\ThemeService::class);

        return view($themeService->resolveHomeView(), [
            'pageTitle' => $meta['title'] ?? site_name(),
            'metaDescription' => $meta['description'] ?? site_name() . ' - ' . site_tagline(),
            'hero' => $hero,
            'stats' => $stats,
            'topCategories' => $topCategories,
            'categoryCourseTabs' => $categoryCourseTabs,
            'featuredCourses' => $featuredCourses,
            'popularCourses' => $popularCourses,
            'featuredInstructors' => $featuredInstructors,
            'featuredBundles' => $featuredBundles,
            'testimonials' => $testimonials,
            'testimonialSettings' => $testimonialSettings,
            'instructorSettings' => $instructorSettings,
            'newsletterSettings' => $newsletterSettings,
            'aboutSettings' => $aboutSettings,
            'discountSettings' => $discountSettings,
            'featureSettings' => $featureSettings,
            'ctaSettings' => $ctaSettings,
        ]);
    }

    /**
     * Resolve media.
     */
    private function resolveMedia(?string $path, ?string $fallback = null): ?string
    {
        if (blank($path)) {
            return blank($fallback) ? null : asset($fallback);
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, 'assets/') || file_exists(public_path($path))) {
            return asset($path);
        }

        $normalized = ltrim(str_replace(['storage/', 'public/'], '', $path), '/');

        if (Storage::disk('public')->exists($normalized)) {
            return asset('storage/' . $normalized);
        }

        return blank($fallback) ? null : asset($fallback);
    }

    /**
     * Resolve price.
     */
    private function resolvePrice(Course $course): float
    {
        if ($course->pricing_model === 'free') {
            return 0.0;
        }

        if ($course->sale_price && $course->sale_price > 0) {
            return (float) $course->sale_price;
        }

        return (float) ($course->regular_price ?? 0);
    }

    /**
     * Format rating.
     */
    private function formatRating(?float $value): ?float
    {
        if ($value === null) {
            return null;
        }

        return round($value, 1);
    }
}
