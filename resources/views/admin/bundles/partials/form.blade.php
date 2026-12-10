@php
    $selectedCourses = collect(old('courses', isset($bundle) ? $bundle->courses->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
@endphp

<!-- Wolinet AI Bundle Builder Card -->
<div class="card border-primary mb-4 shadow-sm" style="background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);">
    <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-2">
        <div class="d-flex align-items-center">
            <span class="badge badge-primary mr-2"><i class="fas fa-magic mr-1"></i> Wolinet AI</span>
            <h4 class="mb-0" style="font-size: 1rem;">AI Bundle Builder &amp; Pricing Assistant</h4>
        </div>
        <span class="badge badge-light border text-muted">Syncs to Moodle Cohorts &amp; RustFS</span>
    </div>
    <div class="card-body py-3">
        <div class="row align-items-end">
            <div class="col-md-9 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1" for="aiBundlePrompt">Bundle Focus / Goal Prompt (Optional — auto-uses selected courses)</label>
                <input type="text" id="aiBundlePrompt" class="form-control form-control-sm" placeholder="e.g. Career-ready Full-Stack & Cloud DevOps specialization bundle for working professionals">
            </div>
            <div class="col-md-3">
                <button type="button" id="btnDraftBundleAi" class="btn btn-sm btn-primary btn-block">
                    <i class="fas fa-wand-magic-sparkles mr-1"></i> Draft Bundle with AI
                </button>
            </div>
        </div>
        <div id="aiBundleDraftStatus" class="mt-2 small"></div>
    </div>
</div>

<form action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if (!empty($method))
        @method($method)
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4>Bundle Details &amp; Curriculum Courses</h4>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Bundle Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('title') is-invalid @enderror" name="title" id="bundleTitleInput" value="{{ old('title', $bundle->title ?? '') }}" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Category / Subcategory</label>
                            <select name="course_category_id" class="form-control select2">
                                <option value="">— Select Category —</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ (string) old('course_category_id', $bundle->course_category_id ?? '') === (string) $cat->id ? 'selected' : '' }}>
                                        {{ $cat->parent_id ? '↳ ' : '' }}{{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Bundle Language</label>
                            <select name="course_language_id" class="form-control select2">
                                <option value="">— Select Language —</option>
                                @foreach($languages as $lang)
                                    <option value="{{ $lang->id }}" {{ (string) old('course_language_id', $bundle->course_language_id ?? '') === (string) $lang->id ? 'selected' : '' }}>
                                        {{ $lang->name }}@if($lang->native_name) ({{ $lang->native_name }})@endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Select Included Courses <span class="text-danger">*</span></label>
                        <select class="form-control select2 @error('courses') is-invalid @enderror" multiple name="courses[]" id="bundleCoursesSelect" required>
                            @foreach($courses as $course)
                                @php
                                    $rawUnitPrice = $course->pricing_model === 'paid' ? (float) ($course->sale_price ?: $course->regular_price ?: 0) : 0;
                                @endphp
                                <option value="{{ $course->id }}" data-price="{{ $rawUnitPrice }}" {{ in_array((int) $course->id, $selectedCourses, true) ? 'selected' : '' }}>
                                    {{ $course->title }} ({{ $course->pricing_model === 'free' ? 'Free' : currency_format($rawUnitPrice) }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">Select at least 2 courses on create. Learners enrolled in this bundle sync automatically to the linked Moodle courses.</small>
                        <div id="bundleSavingsSummary" class="mt-2 p-2 rounded border bg-light small"></div>
                        @error('courses')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label>Description <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" name="description" id="bundleDescriptionInput" rows="6" required>{{ old('description', $bundle->description ?? '') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="border rounded p-3 bg-light">
                        <h6 class="font-weight-bold small text-primary mb-3"><i class="fas fa-search mr-1"></i> SEO &amp; Discovery Metadata</h6>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="small">SEO Title</label>
                                <input type="text" name="seo_title" id="bundleSeoTitle" class="form-control form-control-sm" value="{{ old('seo_title', $bundle->seo_title ?? '') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="small">SEO Tags</label>
                                <input type="text" name="seo_tags" id="bundleSeoTags" class="form-control form-control-sm" value="{{ old('seo_tags', $bundle->seo_tags ?? '') }}" placeholder="tag1, tag2">
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small">SEO Description</label>
                            <textarea name="seo_description" id="bundleSeoDesc" class="form-control form-control-sm" rows="2">{{ old('seo_description', $bundle->seo_description ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h4>Pricing &amp; Status</h4>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Bundle Price ({{ base_currency_code() }}) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" class="form-control @error('price') is-invalid @enderror" name="price" id="bundlePriceInput" value="{{ old('price', $bundle->price ?? 0) }}" required>
                        @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group mb-0">
                        <label>Status <span class="text-danger">*</span></label>
                        <select class="form-control" name="status" required>
                            <option value="active" {{ old('status', $bundle->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $bundle->status ?? 'active') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h4>Sovereign Media Vault (RustFS)</h4>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Featured Cover Image</label>
                        @if(!empty($bundle->featured_image))
                            <div class="mb-2">
                                <img src="{{ $bundle->thumbnail }}" alt="{{ $bundle->title }}" class="img-fluid rounded border" style="max-height: 140px; width: 100%; object-fit: cover;">
                                <div class="custom-control custom-checkbox mt-1">
                                    <input type="checkbox" class="custom-control-input" id="remove_featured_image" name="remove_featured_image" value="1">
                                    <label class="custom-control-label small text-danger" for="remove_featured_image">Remove current image</label>
                                </div>
                            </div>
                        @endif
                        <input type="file" class="form-control-file" name="featured_image" accept="image/*">
                        <small class="form-text text-muted">Stored locally &amp; mirrored to RustFS (`rustfs_media`).</small>
                    </div>

                    <div class="form-group mb-0">
                        <label>Bundle Intro / Trailer Video</label>
                        @if(!empty($bundle->intro_video_url))
                            <div class="mb-2 rounded overflow-hidden border" style="background:#0f172a;">
                                <div class="px-2 py-1 text-white small d-flex justify-content-between" style="background:#013BA6;font-size:11px;">
                                    <span>OUT SCLMS BUNDLE TRAILER</span>
                                    <span>{{ $bundle->intro_video_disk === 'rustfs_media' ? 'RustFS' : 'Direct' }}</span>
                                </div>
                                <video src="{{ $bundle->intro_video_url }}" controls preload="metadata" style="width:100%;max-height:170px;display:block;background:#000;"></video>
                                <div class="p-1 bg-white">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="remove_intro_video" name="remove_intro_video" value="1">
                                        <label class="custom-control-label small text-danger" for="remove_intro_video">Remove current intro video</label>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <input type="file" class="form-control-file" name="intro_video" accept="video/*">
                        <small class="form-text text-muted">Uploaded to private OUT RustFS vault (`rustfs_media`).</small>
                    </div>
                </div>
            </div>

            @if(!empty($bundle->id))
                <div class="card">
                    <div class="card-header">
                        <h4>Academic Engine Sync</h4>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small font-weight-bold text-muted">Moodle Cohort</span>
                            @if($bundle->moodle_cohort_id)
                                <span class="badge badge-info"><i class="fas fa-check-circle mr-1"></i> Synced (#{{ $bundle->moodle_cohort_id }})</span>
                            @else
                                <span class="badge badge-secondary">{{ ucfirst($bundle->engine_sync_status ?? 'Queued') }}</span>
                            @endif
                        </div>
                        <small class="text-muted d-block">Saving automatically provisions/updates the linked Moodle cohort &amp; course shells.</small>
                    </div>
                </div>
            @endif

            <div class="text-right">
                <a href="{{ route('admin.bundles.index') }}" class="btn btn-light mr-2">Cancel</a>
                <button class="btn btn-primary" type="submit">
                    <i class="fas fa-save mr-1"></i> {{ $submitLabel }}
                </button>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const coursesSelect = document.getElementById('bundleCoursesSelect');
    const priceInput = document.getElementById('bundlePriceInput');
    const summaryEl = document.getElementById('bundleSavingsSummary');

    function updateBundleSavings() {
        if (!coursesSelect || !summaryEl) return;
        let total = 0;
        let count = 0;
        Array.from(coursesSelect.selectedOptions).forEach(opt => {
            count++;
            total += parseFloat(opt.getAttribute('data-price') || '0') || 0;
        });
        const bundlePrice = parseFloat(priceInput?.value || '0') || 0;
        if (count === 0) {
            summaryEl.innerHTML = '<span class="text-muted">Select courses above to calculate bundle value and savings.</span>';
            return;
        }
        const savings = Math.max(0, total - bundlePrice);
        const pct = total > 0 ? Math.round((savings / total) * 100) : 0;
        summaryEl.innerHTML = `<strong>${count} Courses Selected</strong> &bull; Individual Value: <strong>${total.toLocaleString()}</strong> &bull; Bundle Price: <strong>${bundlePrice.toLocaleString()}</strong>`
            + (savings > 0 ? ` <span class="badge badge-success ml-1">Save ${pct}% (${savings.toLocaleString()})</span>` : '');
    }

    if (window.jQuery && jQuery(coursesSelect).length) {
        jQuery(coursesSelect).on('change', updateBundleSavings);
    } else if (coursesSelect) {
        coursesSelect.addEventListener('change', updateBundleSavings);
    }
    priceInput?.addEventListener('input', updateBundleSavings);
    updateBundleSavings();

    const aiBtn = document.getElementById('btnDraftBundleAi');
    if (aiBtn) {
        aiBtn.addEventListener('click', async function () {
            const prompt = document.getElementById('aiBundlePrompt')?.value.trim() || '';
            const courseIds = Array.from(coursesSelect?.selectedOptions || []).map(o => parseInt(o.value, 10)).filter(Boolean);
            const statusEl = document.getElementById('aiBundleDraftStatus');
            const orig = aiBtn.innerHTML;
            aiBtn.disabled = true;
            aiBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Drafting...';
            if (statusEl) statusEl.innerHTML = '<span class="text-muted">Generating bundle metadata with Wolinet AI...</span>';

            try {
                const res = await fetch("{{ route('admin.bundles.ai-draft') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({ prompt: prompt, course_ids: courseIds })
                });
                const data = await res.json();
                if (!res.ok || !data.success || !data.draft) throw new Error(data.message || 'AI draft failed');
                const d = data.draft;
                if (d.title) document.getElementById('bundleTitleInput').value = d.title;
                if (d.description) document.getElementById('bundleDescriptionInput').value = d.description;
                if (typeof d.suggested_price !== 'undefined' && priceInput && (!priceInput.value || parseFloat(priceInput.value) === 0)) {
                    priceInput.value = d.suggested_price;
                }
                if (d.seo_title) document.getElementById('bundleSeoTitle').value = d.seo_title;
                if (d.seo_tags) document.getElementById('bundleSeoTags').value = d.seo_tags;
                if (d.seo_description) document.getElementById('bundleSeoDesc').value = d.seo_description;
                updateBundleSavings();
                if (statusEl) statusEl.innerHTML = '<span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i>Bundle details, pricing recommendation, and SEO populated!</span>';
            } catch (e) {
                if (statusEl) statusEl.innerHTML = `<span class="text-danger">${e.message || 'AI draft error.'}</span>`;
            } finally {
                aiBtn.disabled = false;
                aiBtn.innerHTML = orig;
            }
        });
    }
});
</script>
@endpush
