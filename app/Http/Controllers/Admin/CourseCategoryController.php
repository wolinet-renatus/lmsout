<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Course Category Controller
 *
 * This controller handles the management of course categories.
 *
 * @package App\Http\Controllers\Admin
 * @author Renatus Bernardo
 */
class CourseCategoryController extends Controller
{
    /**
     * Display all course categories
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request): View
    {
        $query = CourseCategory::query()
            ->with(['parent:id,name', 'children:id,parent_id,name'])
            ->withCount(['courses', 'subcategoryCourses', 'children'])
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('display_order')
            ->orderBy('name');

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $parentFilter = $request->query('parent_id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%');
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($parentFilter === 'root') {
            $query->whereNull('parent_id');
        } elseif ($parentFilter === 'sub') {
            $query->whereNotNull('parent_id');
        } elseif (is_numeric($parentFilter)) {
            $query->where(function ($q) use ($parentFilter) {
                $q->where('id', (int) $parentFilter)->orWhere('parent_id', (int) $parentFilter);
            });
        }

        $categories = $query->paginate(20)->withQueryString();
        $rootCategories = CourseCategory::whereNull('parent_id')->orderBy('display_order')->orderBy('name')->get(['id', 'name']);

        $statistics = [
            'total' => CourseCategory::count(),
            'subcategories' => CourseCategory::whereNotNull('parent_id')->count(),
            'active' => CourseCategory::where('is_active', true)->count(),
            'inactive' => CourseCategory::where('is_active', false)->count(),
            'synced' => CourseCategory::whereNotNull('moodle_category_id')->count(),
        ];

        return view('admin.course-categories.index', [
            'categories' => $categories,
            'rootCategories' => $rootCategories,
            'statistics' => $statistics,
            'search' => $search,
            'status' => $status,
            'parentFilter' => $parentFilter,
        ]);
    }

    /**
     * Display the create course category form
     */
    public function create(Request $request): View
    {
        $nextOrder = (int) CourseCategory::max('display_order') + 1;

        $category = new CourseCategory([
            'parent_id' => $request->filled('parent_id') ? (int) $request->query('parent_id') : null,
            'is_active' => true,
            'display_order' => $nextOrder,
        ]);

        return view('admin.course-categories.create', [
            'category' => $category,
            'parentOptions' => CourseCategory::whereNull('parent_id')->orderBy('display_order')->orderBy('name')->get(['id', 'name']),
            'formDefaults' => $this->formDefaults($category),
        ]);
    }

    /**
     * Store a new course category or subcategory (with RustFS cover mirror & silent Moodle sync).
     */
    public function store(Request $request, RustFsMediaService $rustFs): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['slug'] = $this->resolveSlug($data['name'], $data['slug'] ?? null);

        if ($request->hasFile('image')) {
            $stored = $rustFs->storeImageAsset($request->file('image'), 'categories/images');
            $data['image_path'] = $stored['path'];
            $data['image_disk'] = $stored['disk'];
        }

        $category = CourseCategory::create($data);
        app(MoodleBridgeService::class)->syncCategoryToEngine($category);

        ToastMagic::success(($category->parent_id ? 'Subcategory' : 'Course category') . ' created successfully.');

        return redirect()->route('admin.course-categories.index');
    }

    /**
     * Display a course category details
     *
     * @param \App\Models\CourseCategory $courseCategory
     * @return \Illuminate\Http\RedirectResponse
     */
    public function show(CourseCategory $courseCategory): RedirectResponse
    {
        return redirect()->route('admin.course-categories.edit', $courseCategory);
    }

    /**
     * Display the edit course category form
     *
     * @param \App\Models\CourseCategory $courseCategory
     * @return \Illuminate\Contracts\View\View
     */
    public function edit(CourseCategory $courseCategory): View
    {
        return view('admin.course-categories.edit', [
            'category' => $courseCategory,
            'parentOptions' => CourseCategory::whereNull('parent_id')
                ->where('id', '!=', $courseCategory->id)
                ->orderBy('display_order')
                ->orderBy('name')
                ->get(['id', 'name']),
            'formDefaults' => $this->formDefaults($courseCategory),
        ]);
    }

    /**
     * Update a course category or subcategory.
     */
    public function update(Request $request, CourseCategory $courseCategory, RustFsMediaService $rustFs): RedirectResponse
    {
        $data = $this->validatedData($request, $courseCategory->id);
        $data['slug'] = $this->resolveSlug($data['name'], $data['slug'] ?? null, $courseCategory->id);

        if ($request->hasFile('image')) {
            if ($courseCategory->image_path) {
                $rustFs->deleteLessonMedia($courseCategory->image_disk ?: 'public', $courseCategory->image_path);
            }
            $stored = $rustFs->storeImageAsset($request->file('image'), 'categories/images');
            $data['image_path'] = $stored['path'];
            $data['image_disk'] = $stored['disk'];
        } elseif ($request->boolean('remove_image') && $courseCategory->image_path) {
            $rustFs->deleteLessonMedia($courseCategory->image_disk ?: 'public', $courseCategory->image_path);
            $data['image_path'] = null;
            $data['image_disk'] = 'public';
        }

        $courseCategory->update($data);
        app(MoodleBridgeService::class)->syncCategoryToEngine($courseCategory);

        ToastMagic::success(($courseCategory->parent_id ? 'Subcategory' : 'Course category') . ' updated successfully.');

        return redirect()->route('admin.course-categories.edit', $courseCategory);
    }

    /**
     * Synchronize all OUT SCLMS course categories & subcategories with the silent academic engine catalog.
     */
    public function syncEngine(Request $request, MoodleBridgeService $bridge): RedirectResponse|JsonResponse
    {
        $categories = CourseCategory::orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
        $synced = 0;
        $skipped = 0;

        foreach ($categories as $category) {
            $res = $bridge->syncCategoryToEngine($category);
            if (! empty($res['ok'])) {
                $synced++;
            } else {
                $skipped++;
            }
        }

        $message = "Academic engine category & subcategory sync complete ({$synced} synced, {$skipped} local-only).";
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'synced' => $synced,
                'skipped' => $skipped,
                'message' => $message,
            ]);
        }

        ToastMagic::success($message);

        return redirect()->route('admin.course-categories.index');
    }

    /**
     * Delete a course category or subcategory.
     */
    public function destroy(CourseCategory $courseCategory, RustFsMediaService $rustFs): RedirectResponse
    {
        Course::where('course_category_id', $courseCategory->id)
            ->update(['course_category_id' => null]);
        Course::where('course_subcategory_id', $courseCategory->id)
            ->update(['course_subcategory_id' => null]);

        if ($courseCategory->image_path) {
            $rustFs->deleteLessonMedia($courseCategory->image_disk ?: 'public', $courseCategory->image_path);
        }

        $courseCategory->delete();

        ToastMagic::success('Course category deleted.');

        return redirect()->route('admin.course-categories.index');
    }

    /**
     * Validate the request data
     */
    private function validatedData(Request $request, ?int $categoryId = null): array
    {
        $data = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('course_categories', 'id')->whereNull('parent_id'),
                function ($attribute, $value, $fail) use ($categoryId) {
                    if ($categoryId && (int) $value === (int) $categoryId) {
                        $fail('A category cannot be its own parent.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'max:140',
                'regex:/^[a-z0-9\-]+$/',
                Rule::unique('course_categories', 'slug')->ignore($categoryId),
            ],
            'icon' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:4096'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'in:0,1,true,false,on,off'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers, and hyphens.',
        ]);

        unset($data['image']);
        $data['parent_id'] = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;
        $data['is_active'] = filter_var($request->input('is_active', $data['is_active'] ?? true), FILTER_VALIDATE_BOOLEAN);
        $data['display_order'] = $data['display_order'] ?? 0;

        return $data;
    }

    /**
     * Get the form defaults
     */
    private function formDefaults(CourseCategory $category): array
    {
        return [
            'parent_id' => old('parent_id', $category->parent_id),
            'is_active' => (bool) old('is_active', $category->is_active ?? true),
            'display_order' => (int) old('display_order', $category->display_order ?? 0),
        ];
    }

    /**
     * Resolve the slug
     *
     * @param string $name
     * @param string|null $slug
     * @param int|null $ignoreId
     * @return string
     */
    private function resolveSlug(string $name, ?string $slug = null, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($slug ?: $name);
        $finalSlug = $baseSlug ?: Str::slug(Str::random(8));

        $query = CourseCategory::query()->where('slug', $finalSlug);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $counter = 1;
        while ($query->exists()) {
            $candidate = $baseSlug . '-' . $counter;
            $query = CourseCategory::query()->where('slug', $candidate);
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }

            if (! $query->exists()) {
                $finalSlug = $candidate;
                break;
            }

            $counter++;
        }

        return $finalSlug;
    }
}
