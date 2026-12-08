<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseLanguage;
use App\Services\FileUploadService;
use App\Services\GeminiService;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Bundle controller — handles administrative course bundle management with AI, RustFS, and Moodle cohort sync.
 *
 * @author Renatus Bernardo
 */
class BundleController extends Controller
{
    public function index()
    {
        $query = Bundle::with(['vendor', 'courses', 'bundleEnrollments', 'categoryRelation:id,name', 'languageRelation:id,name']);

        if (request()->filled('search')) {
            $search = request('search');
            $query->where('title', 'like', "%{$search}%");
        }

        if (request()->filled('status')) {
            $query->where('status', request('status'));
        }

        $bundles = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();
        $pendingCount = Bundle::where('approval_status', 'pending')->count();

        return view('admin.bundles.index', compact('bundles', 'pendingCount'));
    }

    public function create()
    {
        return view('admin.bundles.create', $this->bundleFormData());
    }

    public function store(Request $request, RustFsMediaService $rustFs, FileUploadService $fileUpload, MoodleBridgeService $bridge)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'courses' => 'required|array|min:2',
            'courses.*' => 'exists:courses,id',
            'course_category_id' => 'nullable|exists:course_categories,id',
            'course_language_id' => 'nullable|exists:course_languages,id',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_tags' => 'nullable|string|max:255',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:4096',
            'intro_video' => 'nullable|file|mimes:mp4,avi,mov,webm|max:512000',
            'status' => 'required|in:active,inactive',
        ]);

        $imagePath = null;
        $imageDisk = 'public';
        if ($request->hasFile('featured_image')) {
            $storedImg = $rustFs->storeImageAsset($request->file('featured_image'), 'bundles/images');
            $imagePath = $storedImg['path'];
            $imageDisk = $storedImg['disk'];
        }

        $introVideoPath = null;
        $introVideoDisk = null;
        if ($request->hasFile('intro_video')) {
            $storedVid = $fileUpload->uploadSovereignIntroVideo($request->file('intro_video'));
            $introVideoPath = $storedVid['path'];
            $introVideoDisk = $storedVid['disk'];
        }

        $bundle = Bundle::create([
            'vendor_id' => auth()->id(),
            'course_category_id' => $request->filled('course_category_id') ? (int) $request->course_category_id : null,
            'course_language_id' => $request->filled('course_language_id') ? (int) $request->course_language_id : null,
            'title' => $request->title,
            'description' => $request->description,
            'seo_title' => $request->seo_title,
            'seo_description' => $request->seo_description,
            'seo_tags' => $request->seo_tags,
            'price' => $request->price,
            'status' => $request->status,
            'approval_status' => 'approved',
            'featured_image' => $imagePath,
            'featured_image_disk' => $imageDisk,
            'intro_video' => $introVideoPath,
            'intro_video_disk' => $introVideoDisk,
            'engine_sync_status' => 'queued',
        ]);

        $bundle->courses()->attach($request->courses);
        $bridge->syncBundleToEngine($bundle);

        ToastMagic::success('Bundle created successfully with sovereign media & engine sync.');
        return redirect()->route('admin.bundles.index');
    }

    public function edit(Bundle $bundle)
    {
        $bundle->load(['courses', 'categoryRelation', 'languageRelation']);
        return view('admin.bundles.edit', array_merge(['bundle' => $bundle], $this->bundleFormData()));
    }

    public function update(Request $request, Bundle $bundle, RustFsMediaService $rustFs, FileUploadService $fileUpload, MoodleBridgeService $bridge)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'courses' => 'required|array|min:1',
            'courses.*' => 'exists:courses,id',
            'course_category_id' => 'nullable|exists:course_categories,id',
            'course_language_id' => 'nullable|exists:course_languages,id',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_tags' => 'nullable|string|max:255',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:4096',
            'intro_video' => 'nullable|file|mimes:mp4,avi,mov,webm|max:512000',
            'status' => 'required|in:active,inactive',
        ]);

        $imagePath = $bundle->featured_image;
        $imageDisk = $bundle->featured_image_disk ?: 'public';
        if ($request->hasFile('featured_image')) {
            if ($bundle->featured_image) {
                $rustFs->deleteLessonMedia($bundle->featured_image_disk ?: 'public', $bundle->featured_image);
            }
            $storedImg = $rustFs->storeImageAsset($request->file('featured_image'), 'bundles/images');
            $imagePath = $storedImg['path'];
            $imageDisk = $storedImg['disk'];
        } elseif ($request->boolean('remove_featured_image')) {
            if ($bundle->featured_image) {
                $rustFs->deleteLessonMedia($bundle->featured_image_disk ?: 'public', $bundle->featured_image);
            }
            $imagePath = null;
            $imageDisk = 'public';
        }

        $introVideoPath = $bundle->intro_video;
        $introVideoDisk = $bundle->intro_video_disk;
        if ($request->hasFile('intro_video')) {
            if ($bundle->intro_video && ! str_starts_with($bundle->intro_video, 'http')) {
                $rustFs->deleteLessonMedia($bundle->intro_video_disk ?: 'public', $bundle->intro_video);
            }
            $storedVid = $fileUpload->uploadSovereignIntroVideo($request->file('intro_video'));
            $introVideoPath = $storedVid['path'];
            $introVideoDisk = $storedVid['disk'];
        } elseif ($request->boolean('remove_intro_video')) {
            if ($bundle->intro_video && ! str_starts_with($bundle->intro_video, 'http')) {
                $rustFs->deleteLessonMedia($bundle->intro_video_disk ?: 'public', $bundle->intro_video);
            }
            $introVideoPath = null;
            $introVideoDisk = null;
        }

        $bundle->update([
            'course_category_id' => $request->filled('course_category_id') ? (int) $request->course_category_id : null,
            'course_language_id' => $request->filled('course_language_id') ? (int) $request->course_language_id : null,
            'title' => $request->title,
            'description' => $request->description,
            'seo_title' => $request->seo_title,
            'seo_description' => $request->seo_description,
            'seo_tags' => $request->seo_tags,
            'price' => $request->price,
            'status' => $request->status,
            'featured_image' => $imagePath,
            'featured_image_disk' => $imageDisk,
            'intro_video' => $introVideoPath,
            'intro_video_disk' => $introVideoDisk,
        ]);

        $bundle->courses()->sync($request->courses);
        $bridge->syncBundleToEngine($bundle);

        ToastMagic::success('Bundle updated successfully.');
        return redirect()->route('admin.bundles.index');
    }

    /**
     * AI-assisted Bundle Builder: drafts compelling bundle title, overview, SEO, and recommended discounted price.
     */
    public function aiDraft(Request $request, GeminiService $geminiService): JsonResponse
    {
        $request->validate([
            'prompt' => 'nullable|string|max:1000',
            'course_ids' => 'nullable|array',
            'course_ids.*' => 'integer|exists:courses,id',
        ]);

        $selectedCourses = ! empty($request->course_ids)
            ? Course::whereIn('id', $request->course_ids)->get(['id', 'title', 'category', 'regular_price', 'pricing_model'])
            : collect();

        $totalPrice = $selectedCourses->sum(fn ($c) => $c->pricing_model === 'paid' ? (float) ($c->regular_price ?? 0) : 0);
        $suggestedPrice = $totalPrice > 0 ? round($totalPrice * 0.75, -2) : 0;

        $courseNames = $selectedCourses->pluck('title')->filter()->values()->all();
        $topicHint = trim((string) ($request->input('prompt') ?: implode(', ', $courseNames) ?: 'Career Specialization Track'));

        $studioResult = $geminiService->generateStudioContent('additional_bundle', $topicHint);
        $studioData = is_array($studioResult['data'] ?? null) ? $studioResult['data'] : [];

        $fallbackTitle = $courseNames !== []
            ? (\Illuminate\Support\Str::limit($courseNames[0], 32, '') . ' & Mastery Track (' . count($courseNames) . '-Course Bundle)')
            : (\Illuminate\Support\Str::title(\Illuminate\Support\Str::limit($topicHint, 45, '')) . ' Complete Bundle');

        $bullets = $courseNames !== []
            ? implode("\n", array_map(fn ($t) => "• Full access to {$t}", $courseNames))
            : "• Structured multi-course curriculum\n• Interactive labs, quizzes, and verifiable certificates";

        $description = "Master a complete end-to-end learning pathway designed for academic and career readiness.\n\nIncluded Modules & Highlights:\n{$bullets}\n\n"
            . ($studioData['seo_description'] ?? 'Includes sovereign adaptive video lessons, auto-graded assessments, and unified progress tracking.');

        return response()->json([
            'success' => true,
            'source' => $studioResult['source'] ?? 'template',
            'draft' => [
                'title' => $studioData['seo_title'] ?? $fallbackTitle,
                'description' => $description,
                'suggested_price' => $suggestedPrice,
                'individual_total' => $totalPrice,
                'seo_title' => $studioData['seo_title'] ?? $fallbackTitle,
                'seo_tags' => $studioData['seo_tags'] ?? ($studioData['tags'] ?? 'lms out, bundle, specialization'),
                'seo_description' => $studioData['seo_description'] ?? \Illuminate\Support\Str::limit(strip_tags($description), 155),
            ],
        ]);
    }

    /**
     * Trigger silent Moodle cohort & course bindings sync for a bundle.
     */
    public function syncEngine(Bundle $bundle, MoodleBridgeService $bridge)
    {
        $res = $bridge->syncBundleToEngine($bundle);
        if (! empty($res['ok'])) {
            ToastMagic::success("Bundle synced with Academic Engine (Cohort #{$res['moodle_cohort_id']}).");
        } else {
            ToastMagic::info('Bundle queued for Academic Engine sync: ' . ($res['reason'] ?? ($res['error'] ?? 'local mode')));
        }
        return back();
    }

    public function approve(Bundle $bundle)
    {
        $bundle->update(['approval_status' => 'approved']);
        ToastMagic::success("Bundle '{$bundle->title}' approved successfully.");
        return back();
    }

    public function reject(Bundle $bundle)
    {
        $bundle->update(['approval_status' => 'rejected']);
        ToastMagic::info("Bundle '{$bundle->title}' rejected.");
        return back();
    }

    public function destroy(Bundle $bundle, RustFsMediaService $rustFs)
    {
        if ($bundle->featured_image) {
            $rustFs->deleteLessonMedia($bundle->featured_image_disk ?: 'public', $bundle->featured_image);
        }
        if ($bundle->intro_video && ! str_starts_with($bundle->intro_video, 'http')) {
            $rustFs->deleteLessonMedia($bundle->intro_video_disk ?: 'public', $bundle->intro_video);
        }
        $bundle->delete();
        ToastMagic::success('Bundle deleted successfully.');
        return redirect()->route('admin.bundles.index');
    }

    private function bundleFormData(): array
    {
        return [
            'courses' => Course::where('status', 'published')->orderBy('title')->get(['id', 'title', 'regular_price', 'sale_price', 'pricing_model', 'price_currency', 'category']),
            'categories' => CourseCategory::where('is_active', true)->orderBy('display_order')->orderBy('name')->get(['id', 'parent_id', 'name']),
            'languages' => CourseLanguage::where('is_active', true)->orderBy('display_order')->orderBy('name')->get(['id', 'name', 'native_name']),
        ];
    }
}
