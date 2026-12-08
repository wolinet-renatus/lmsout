@extends('layouts.instructor')

@section('content')
<section class="section-padding section-bg fix">
    <div class="container">
        <div class="dashboard-layout">
            @include('instructor.partials.sidebar')

            <div class="dashboard-main">
                <div class="section-title wow fadeInUp mb-3">
                    <h6>Create Bundle</h6>
                    <h2>Offer A New Course Bundle</h2>
                </div>

                <div class="dashboard-content-section p-4">
                    <div class="card border-primary bg-light mb-4">
                        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <strong class="text-primary"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Wolinet AI Bundle Assistant</strong>
                                <div class="small text-muted">Select your courses below, optionally enter a focus prompt, and draft bundle copy &amp; pricing.</div>
                            </div>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="text" id="instBundleAiPrompt" class="form-control form-control-sm" placeholder="Optional theme..." style="min-width:200px;">
                                <button type="button" id="instBundleAiBtn" class="btn btn-sm btn-primary text-nowrap">
                                    <i class="fa-solid fa-sparkles me-1"></i> AI Draft
                                </button>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('instructor.bundles.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="title" class="form-label">Bundle Title</label>
                                <input type="text" class="form-control" id="title" name="title" value="{{ old('title') }}" required>
                            </div>

                            <div class="col-md-6">
                                <label for="course_category_id" class="form-label">Category</label>
                                <select class="form-select" id="course_category_id" name="course_category_id">
                                    <option value="">-- Select Category --</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ old('course_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="course_language_id" class="form-label">Language</label>
                                <select class="form-select" id="course_language_id" name="course_language_id">
                                    <option value="">-- Select Language --</option>
                                    @foreach($languages as $lang)
                                        <option value="{{ $lang->id }}" {{ old('course_language_id') == $lang->id ? 'selected' : '' }}>{{ $lang->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="5" required>{{ old('description') }}</textarea>
                            </div>

                            <div class="col-md-6">
                                <label for="price" class="form-label">Price ({{ currency_symbol() }})</label>
                                <input type="number" step="0.01" class="form-control" id="price" name="price" value="{{ old('price', 0) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select w-100" id="status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label for="courses" class="form-label">Select Courses to Include</label>
                                <select class="form-select select2 w-100" id="courses" name="courses[]" multiple required>
                                    @foreach($courses as $course)
                                        <option value="{{ $course->id }}">{{ $course->title }} ({{ currency_format($course->regular_price ?? $course->price) }})</option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1">Minimum 2 courses required. Bundles sync silently after admin approval.</small>
                            </div>

                            <div class="col-md-6">
                                <label for="featured_image" class="form-label">Cover Image</label>
                                <input type="file" class="form-control" id="featured_image" name="featured_image" accept="image/*">
                            </div>

                            <div class="col-md-6">
                                <label for="intro_video" class="form-label">Intro Trailer Video (Optional)</label>
                                <input type="file" class="form-control" id="intro_video" name="intro_video" accept="video/mp4,video/webm,video/quicktime">
                            </div>

                            <div class="col-md-12 mt-2">
                                <button type="submit" class="theme-btn w-100"><i class="fas fa-layer-group me-1"></i> Create Bundle</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.getElementById('instBundleAiBtn')?.addEventListener('click', async function () {
    const btn = this;
    const courseSelect = document.getElementById('courses');
    const courseIds = Array.from(courseSelect?.selectedOptions || []).map(o => parseInt(o.value, 10)).filter(Boolean);
    let statusEl = document.getElementById('instBundleAiStatus');
    if (!statusEl) {
        statusEl = document.createElement('div');
        statusEl.id = 'instBundleAiStatus';
        statusEl.className = 'small mt-2';
        btn.parentElement?.appendChild(statusEl);
    }
    statusEl.innerHTML = '<span class="text-muted">Drafting bundle with Wolinet AI...</span>';
    btn.disabled = true;
    try {
        const res = await fetch('{{ route("instructor.bundles.ai-draft") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                prompt: document.getElementById('instBundleAiPrompt')?.value || '',
                course_ids: courseIds
            })
        });
        const data = await res.json();
        if (!res.ok || !data.success || !data.draft) {
            throw new Error(data.message || 'AI bundle draft failed.');
        }
        document.getElementById('title').value = data.draft.title || '';
        document.getElementById('description').value = data.draft.description || '';
        if (data.draft.suggested_price > 0) {
            document.getElementById('price').value = data.draft.suggested_price;
        }
        statusEl.innerHTML = '<span class="text-success">Bundle draft applied cleanly.</span>';
    } catch (e) {
        statusEl.innerHTML = `<span class="text-danger">${e.message || 'Could not draft bundle with Wolinet AI.'}</span>`;
    } finally {
        btn.disabled = false;
    }
});
</script>
@endsection
