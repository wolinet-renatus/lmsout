<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Services\MoodleBridgeService;
use Illuminate\Database\Seeder;

/**
 * Idempotent Course Subcategory & Academic Engine Sync Seeder.
 *
 * @author Renatus Bernardo
 */
class CourseSubcategorySeeder extends Seeder
{
    /**
     * Seed subcategories under active parent categories and map matching courses.
     */
    public function run(): void
    {
        $map = [
            'web-development' => [
                ['name' => 'Full-Stack & Laravel', 'slug' => 'full-stack-laravel', 'icon' => 'fa-solid fa-layer-group'],
                ['name' => 'Frontend & React', 'slug' => 'frontend-react', 'icon' => 'fa-brands fa-react'],
                ['name' => 'Office & Computer Applications', 'slug' => 'office-computer-applications', 'icon' => 'fa-solid fa-desktop'],
            ],
            'data-science-ai' => [
                ['name' => 'Generative AI & LLMs', 'slug' => 'generative-ai-llms', 'icon' => 'fa-solid fa-wand-magic-sparkles'],
                ['name' => 'Applied Machine Learning', 'slug' => 'applied-machine-learning', 'icon' => 'fa-solid fa-brain'],
            ],
            'ui-ux-product-design' => [
                ['name' => 'Product & Figma UI/UX', 'slug' => 'product-figma-ui-ux', 'icon' => 'fa-solid fa-pen-nib'],
                ['name' => 'Graphic & Motion Design', 'slug' => 'graphic-motion-design', 'icon' => 'fa-solid fa-film'],
            ],
            'digital-marketing' => [
                ['name' => 'SEO & Growth Analytics', 'slug' => 'seo-growth-analytics', 'icon' => 'fa-solid fa-chart-line'],
            ],
            'business-strategy' => [
                ['name' => 'Agile & Product Leadership', 'slug' => 'agile-product-leadership', 'icon' => 'fa-solid fa-diagram-project'],
            ],
            'cloud-cybersecurity' => [
                ['name' => 'Cloud Native & DevOps', 'slug' => 'cloud-native-devops', 'icon' => 'fa-solid fa-cloud'],
                ['name' => 'Networking & Cyber Defense', 'slug' => 'networking-cyber-defense', 'icon' => 'fa-solid fa-shield-halved'],
            ],
            'development' => [
                ['name' => 'Software Architecture', 'slug' => 'software-architecture', 'icon' => 'fa-solid fa-cubes'],
            ],
            'design' => [
                ['name' => 'Visual Brand Identity', 'slug' => 'visual-brand-identity', 'icon' => 'fa-solid fa-palette'],
            ],
            'business' => [
                ['name' => 'Project Management', 'slug' => 'project-management', 'icon' => 'fa-solid fa-briefcase'],
            ],
            'education-teaching' => [
                ['name' => 'Digital Pedagogy & LMS', 'slug' => 'digital-pedagogy-lms', 'icon' => 'fa-solid fa-chalkboard-user'],
            ],
        ];

        $bridge = app(MoodleBridgeService::class);
        $createdByParentSlug = [];

        foreach ($map as $parentSlug => $children) {
            $parent = CourseCategory::where('slug', $parentSlug)->first();
            if (! $parent) {
                continue;
            }
            if ($bridge->isConfiguredAndEnabled() && ! $parent->moodle_category_id) {
                $bridge->syncCategoryToEngine($parent);
            }

            foreach ($children as $idx => $child) {
                $sub = CourseCategory::updateOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'parent_id' => $parent->id,
                        'name' => $child['name'],
                        'description' => $child['name'] . ' specialization under ' . $parent->name,
                        'icon' => $child['icon'],
                        'display_order' => $idx + 1,
                        'is_active' => true,
                    ]
                );

                if ($bridge->isConfiguredAndEnabled() && ! $sub->moodle_category_id) {
                    $bridge->syncCategoryToEngine($sub->fresh('parent'));
                }

                $createdByParentSlug[$parent->id][] = $sub;
            }
        }

        // Map existing courses with null course_subcategory_id to a fitting subcategory
        $courses = Course::whereNull('course_subcategory_id')->whereNotNull('course_category_id')->get();
        foreach ($courses as $course) {
            $subs = $createdByParentSlug[$course->course_category_id] ?? [];
            if ($subs === []) {
                continue;
            }
            $title = mb_strtolower($course->title);
            $matched = $subs[0];
            foreach ($subs as $sub) {
                if (str_contains($title, 'computer') && str_contains($sub->slug, 'computer')) {
                    $matched = $sub;
                    break;
                }
                if ((str_contains($title, 'video') || str_contains($title, 'graphic')) && str_contains($sub->slug, 'graphic')) {
                    $matched = $sub;
                    break;
                }
                if ((str_contains($title, 'network') || str_contains($title, 'ccna') || str_contains($title, 'security')) && str_contains($sub->slug, 'cyber')) {
                    $matched = $sub;
                    break;
                }
            }
            $course->update(['course_subcategory_id' => $matched->id]);
        }

        if ($bridge->isConfiguredAndEnabled()) {
            foreach (Bundle::with('courses')->whereNull('moodle_cohort_id')->get() as $bundle) {
                $bridge->syncBundleToEngine($bundle);
            }
        }
    }
}
