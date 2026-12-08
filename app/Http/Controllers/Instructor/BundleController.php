<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseLanguage;
use App\Services\GeminiService;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Bundle controller — handles instructor studio workflows and cohort delivery.
 *
 * @author Renatus Bernardo
 */
class BundleController extends Controller
{
    /**
     * Display a listing of the resource records.
     */
    public function index()
    {
        $query = Bundle::where('vendor_id', auth()->id())
                    ->with(['courses', 'bundleEnrollments']);
        
        if (request()->has('search') && request()->search) {
            $search = request()->search;
            $query->where('title', 'like', "%{$search}%");
        }

        if (request()->has('status') && request()->status) {
            $query->where('status', request()->status);
        }

        $bundles = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('instructor.bundles.index', compact('bundles'));
    }

    /**
     * Show the form for creating a new resource record.
     */
    public function create()
    {
        $courses = Course::where('instructor_id', auth()->id())->where('status', 'published')->get();
        $categories = CourseCategory::orderBy('name')->get(['id', 'name', 'parent_id']);
        $languages = CourseLanguage::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);

        return view('instructor.bundles.create', compact('courses', 'categories', 'languages'));
    }

    /**
     * Validate and persist a newly created resource record.
     */
    public function store(Request $request, RustFsMediaService $rustFs, MoodleBridgeService $bridge)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'course_category_id' => 'nullable|integer|exists:course_categories,id',
            'course_language_id' => 'nullable|integer|exists:course_languages,id',
            'courses' => 'required|array|min:2',
            'courses.*' => 'exists:courses,id',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'intro_video' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:102400',
            'status' => 'required|in:active,inactive',
        ]);

        // Ensure instructor owns these courses
        $ownedCourses = Course::whereIn('id', $request->courses)->where('instructor_id', auth()->id())->count();
        if ($ownedCourses !== count($request->courses)) {
            ToastMagic::error('You can only bundle your own courses.');
            return back();
        }

        $imagePath = null;
        $imageDisk = 'public';
        if ($request->hasFile('featured_image')) {
            $stored = $rustFs->storeImageAsset($request->file('featured_image'), 'bundles/images');
            $imagePath = $stored['path'];
            $imageDisk = $stored['disk'];
        }

        $videoPath = null;
        $videoDisk = null;
        if ($request->hasFile('intro_video')) {
            $storedVideo = $rustFs->storeRawVideo($request->file('intro_video'), 'bundles/videos');
            $videoPath = $storedVideo['path'];
            $videoDisk = $storedVideo['disk'];
        }

        $bundle = Bundle::create([
            'vendor_id' => auth()->id(),
            'course_category_id' => $request->input('course_category_id') ?: null,
            'course_language_id' => $request->input('course_language_id') ?: null,
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'status' => $request->status,
            'approval_status' => 'pending', // Requires admin approval
            'featured_image' => $imagePath,
            'featured_image_disk' => $imageDisk,
            'intro_video' => $videoPath,
            'intro_video_disk' => $videoDisk,
        ]);

        $bundle->courses()->attach($request->courses);
        $bridge->syncBundleToEngine($bundle->fresh('courses'));

        ToastMagic::success('Bundle created successfully. Waiting for admin approval.');
        return redirect()->route('instructor.bundles.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Bundle $bundle)
    {
        if ($bundle->vendor_id !== auth()->id()) {
            abort(403);
        }

        $courses = Course::where('instructor_id', auth()->id())->where('status', 'published')->get();
        $categories = CourseCategory::orderBy('name')->get(['id', 'name', 'parent_id']);
        $languages = CourseLanguage::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);

        return view('instructor.bundles.edit', compact('bundle', 'courses', 'categories', 'languages'));
    }

    /**
     * Validate and update the specified resource record.
     */
    public function update(Request $request, Bundle $bundle, RustFsMediaService $rustFs, MoodleBridgeService $bridge)
    {
        if ($bundle->vendor_id !== auth()->id()) {
            abort(403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'course_category_id' => 'nullable|integer|exists:course_categories,id',
            'course_language_id' => 'nullable|integer|exists:course_languages,id',
            'courses' => 'required|array|min:2',
            'courses.*' => 'exists:courses,id',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'intro_video' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:102400',
            'status' => 'required|in:active,inactive',
        ]);

        $ownedCourses = Course::whereIn('id', $request->courses)->where('instructor_id', auth()->id())->count();
        if ($ownedCourses !== count($request->courses)) {
            ToastMagic::error('You can only bundle your own courses.');
            return back();
        }

        if ($request->hasFile('featured_image')) {
            $stored = $rustFs->storeImageAsset($request->file('featured_image'), 'bundles/images');
            $bundle->featured_image = $stored['path'];
            $bundle->featured_image_disk = $stored['disk'];
        }

        if ($request->hasFile('intro_video')) {
            $storedVideo = $rustFs->storeRawVideo($request->file('intro_video'), 'bundles/videos');
            $bundle->intro_video = $storedVideo['path'];
            $bundle->intro_video_disk = $storedVideo['disk'];
        }

        $bundle->update([
            'course_category_id' => $request->input('course_category_id') ?: null,
            'course_language_id' => $request->input('course_language_id') ?: null,
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'status' => $request->status,
        ]);

        $bundle->courses()->sync($request->courses);
        $bridge->syncBundleToEngine($bundle->fresh('courses'));

        ToastMagic::success('Bundle updated successfully.');
        return redirect()->route('instructor.bundles.index');
    }

    /**
     * AI-assisted Bundle Draft for Instructors.
     */
    public function aiDraft(Request $request, GeminiService $geminiService): JsonResponse
    {
        $request->validate([
            'prompt' => 'nullable|string|max:1000',
            'course_ids' => 'nullable|array',
            'course_ids.*' => 'integer|exists:courses,id',
        ]);

        $selectedCourses = ! empty($request->course_ids)
            ? Course::where('instructor_id', auth()->id())->whereIn('id', $request->course_ids)->get(['id', 'title', 'regular_price', 'pricing_model'])
            : collect();

        $totalPrice = $selectedCourses->sum(fn ($c) => $c->pricing_model === 'paid' ? (float) ($c->regular_price ?? 0) : 0);
        $suggestedPrice = $totalPrice > 0 ? round($totalPrice * 0.75, -2) : 0;
        $courseNames = $selectedCourses->pluck('title')->filter()->values()->all();
        $topicHint = trim((string) ($request->input('prompt') ?: implode(', ', $courseNames) ?: 'Instructor Bundle'));

        $studioResult = $geminiService->generateStudioContent('additional_bundle', $topicHint);
        if (! ($studioResult['ok'] ?? false) || empty($studioResult['data']) || ! is_array($studioResult['data'])) {
            return response()->json([
                'success' => false,
                'message' => $studioResult['error'] ?? 'Wolinet AI could not generate a bundle draft.',
            ], (int) ($studioResult['status'] ?? 502));
        }

        $studioData = $studioResult['data'];
        $bullets = $courseNames !== []
            ? implode("\n", array_map(fn ($t) => "• Full access to {$t}", $courseNames))
            : '';

        $seoDesc = trim((string) ($studioData['seo_description'] ?? ''));
        $description = $bullets !== ''
            ? trim($seoDesc . "\n\nIncluded Courses:\n{$bullets}")
            : $seoDesc;

        return response()->json([
            'success' => true,
            'source' => $studioResult['source'],
            'draft' => [
                'title' => (string) ($studioData['seo_title'] ?? $topicHint),
                'description' => $description,
                'suggested_price' => $suggestedPrice,
            ],
        ]);
    }

    /**
     * Remove the specified resource record from storage.
     */
    public function destroy(Bundle $bundle)
    {
        if ($bundle->vendor_id !== auth()->id()) {
            abort(403);
        }

        $bundle->delete();
        ToastMagic::success('Bundle deleted successfully.');
        return redirect()->route('instructor.bundles.index');
    }
}
