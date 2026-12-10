@extends('layouts.app')

@push('meta')
    <meta property="og:title" content="{{ $bundle->seo_title ?: $bundle->title }} | {{ site_name() }}">
    <meta property="og:description" content="{{ $bundle->seo_description ?: Str::limit(strip_tags($bundle->description ?? $bundle->title), 160) }}">
    <meta property="og:image" content="{{ $bundle->thumbnail }}">
    <meta property="og:url" content="{{ url()->current() }}">
@endpush

@push('styles')
<style>
    .lmsout-bd-page {
        background-color: #f8fafc;
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        padding-bottom: 36px;
    }
    .lmsout-bd-header {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 0;
    }
    .lmsout-bd-cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(1, 59, 166, 0.08);
        border: 1px solid rgba(1, 59, 166, 0.16);
        color: var(--theme);
        font-size: 11px;
        font-weight: 600;
        padding: 2px 9px;
        border-radius: 999px;
    }
    .lmsout-bd-title {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
        margin: 0;
    }
    .lmsout-bd-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 6px;
    }
    .lmsout-bd-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
    }
    .out-player-shell {
        background: #0f172a;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.10);
        margin-bottom: 12px;
        border: 1px solid #1e293b;
    }
    .out-player-topbar {
        background: linear-gradient(135deg, #013BA6 0%, #0f172a 100%);
        padding: 8px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border-bottom: 2px solid #F4ED2D;
    }
    .out-player-brand-pill {
        background: #F4ED2D;
        color: #013BA6;
        font-size: 10.5px;
        font-weight: 800;
        padding: 2px 9px;
        border-radius: 999px;
    }
    .out-player-title {
        font-size: 12.5px;
        font-weight: 600;
        color: #ffffff;
    }
    .out-player-stream-badge {
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 9px;
        border-radius: 999px;
    }
    .out-player-stage {
        position: relative;
        background: #020617;
        aspect-ratio: 16 / 9;
        max-height: 290px;
        width: 100%;
        overflow: hidden;
    }
    .out-player-video, .out-player-poster-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .out-player-poster {
        position: absolute;
        inset: 0;
        z-index: 2;
        cursor: pointer;
    }
    .out-player-poster-scrim {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.14) 0%, rgba(15, 23, 42, 0.44) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.2s ease;
    }
    .out-player-poster:hover .out-player-poster-scrim {
        background: rgba(15, 23, 42, 0.52);
    }
    .out-player-hero-play-circle {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: rgba(1, 59, 166, 0.92);
        border: 2px solid #F4ED2D;
        color: #ffffff;
        font-size: 19px;
        padding-left: 3px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease, background-color 0.2s ease;
    }
    .out-player-poster:hover .out-player-hero-play-circle {
        transform: scale(1.1);
        background: #013BA6;
    }
    .out-player-watermark {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 3;
        pointer-events: none;
        background: rgba(15, 23, 42, 0.62);
        color: #ffffff;
        border: 1px solid rgba(244, 237, 45, 0.45);
        font-size: 11px;
        font-weight: 700;
        padding: 2px 9px;
        border-radius: 6px;
    }
    .lmsout-bd-tabs-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .lmsout-bd-tabs-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 14px;
    }
    .lmsout-bd-tabs-nav .nav-link {
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
    }
    .lmsout-bd-tabs-nav .nav-link.active {
        background: var(--theme);
        color: #ffffff;
    }
    .lmsout-bd-tabs-body {
        padding: 14px 16px;
        max-height: 290px;
        overflow-y: auto;
    }
    .lmsout-bd-sidebar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        position: sticky;
        top: 84px;
    }
</style>
@endpush

@section('content')
<div class="lmsout-bd-page">
    {{-- 1. Compact Header Strip --}}
    <section class="lmsout-bd-header">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                    <span class="lmsout-bd-cat-pill">
                        <i class="fa-solid fa-layer-group"></i> Bundle ({{ $bundle->courses->count() }} Courses)
                    </span>
                    @if($bundle->categoryRelation)
                        <span class="lmsout-bd-cat-pill">
                            <i class="fa-solid fa-tag"></i> {{ $bundle->categoryRelation->name }}
                        </span>
                    @endif
                    <h1 class="lmsout-bd-title">{{ $bundle->title }}</h1>
                </div>
                @if($bundle->vendor)
                    <span class="small text-muted">
                        By <strong class="text-dark">{{ $bundle->vendor->name }}</strong>
                    </span>
                @endif
            </div>

            <div class="lmsout-bd-meta">
                <span class="lmsout-bd-pill"><i class="fa-solid fa-book-open"></i> {{ $bundle->courses->count() }} Courses Included</span>
                <span class="lmsout-bd-pill"><i class="fa-solid fa-users"></i> {{ number_format($totalStudents) }} Students</span>
                @if($bundle->languageRelation)
                    <span class="lmsout-bd-pill"><i class="fa-solid fa-globe"></i> {{ $bundle->languageRelation->name }}</span>
                @endif
            </div>
        </div>
    </section>

    {{-- 2. Main Above-The-Fold Bundle Workspace --}}
    <section class="pt-3">
        <div class="container">
            <div class="row g-3 align-items-start">
                <div class="col-lg-8">
                    {{-- Compact Inline Player / Bundle Trailer Stage --}}
                    <div class="out-player-shell" id="outBundlePlayerShell">
                        <div class="out-player-topbar">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="out-player-brand-pill"><i class="fa-solid fa-shield-halved me-1"></i> OUT SCLMS</span>
                                <span class="out-player-title text-truncate">{{ $bundle->title }}</span>
                            </div>
                            <span class="out-player-stream-badge">{{ $bundle->intro_video_url ? 'Trailer' : $bundle->courses->count() . ' Courses' }}</span>
                        </div>

                        <div class="out-player-stage">
                            <div class="out-player-watermark d-none" id="outBundleWatermark" aria-hidden="true">
                                <i class="fa-solid fa-graduation-cap me-1"></i> OUT SCLMS
                            </div>

                            <div class="out-player-poster" id="outBundlePosterOverlay" role="button" tabindex="0"
                                 data-has-video="{{ $bundle->intro_video_url ? '1' : '0' }}"
                                 aria-label="{{ $bundle->intro_video_url ? 'Play ' . $bundle->title : 'View Included Courses' }}">
                                <img src="{{ $bundle->thumbnail }}" alt="{{ $bundle->title }}" class="out-player-poster-img">
                                <div class="out-player-poster-scrim">
                                    <span class="out-player-hero-play-circle" id="outBundlePlayBtn">
                                        <i class="fa-solid {{ $bundle->intro_video_url ? 'fa-play' : 'fa-layer-group' }}"></i>
                                    </span>
                                </div>
                            </div>

                            @if($bundle->intro_video_url)
                                <video id="outBundleVideoEl"
                                    class="out-player-video d-none"
                                    controls
                                    playsinline
                                    webkit-playsinline
                                    x5-playsinline="true"
                                    x5-video-player-type="h5"
                                    preload="auto"
                                    controlsList="nodownload"
                                    src="{{ $bundle->intro_video_url }}"
                                    poster="{{ $bundle->thumbnail }}"></video>
                            @endif
                        </div>
                    </div>

                    {{-- Unified Compact Native Tabbed Details Card --}}
                    <div class="lmsout-bd-tabs-card" id="bundleDetailsWorkspace">
                        <div class="lmsout-bd-tabs-header">
                            <ul class="nav lmsout-bd-tabs-nav gap-2" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="bdTabOverviewBtn" data-bs-toggle="tab" data-bs-target="#bdPaneOverview" type="button" role="tab">
                                        <i class="fa-solid fa-circle-info me-1"></i> Overview
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="bdTabCoursesBtn" data-bs-toggle="tab" data-bs-target="#bdPaneCourses" type="button" role="tab">
                                        <i class="fa-solid fa-layer-group me-1"></i> Included Courses ({{ $bundle->courses->count() }})
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="tab-content lmsout-bd-tabs-body">
                            <div class="tab-pane fade show active" id="bdPaneOverview" role="tabpanel">
                                <h2 class="fw-bold mb-2" style="font-size:14px;">About this Bundle</h2>
                                <div class="small text-secondary" style="line-height:1.65;">
                                    {!! $bundle->description ? nl2br(e($bundle->description)) : 'A structured multi-course learning pathway bundled for complete mastery.' !!}
                                </div>
                            </div>

                            <div class="tab-pane fade" id="bdPaneCourses" role="tabpanel">
                                @foreach($bundle->courses as $course)
                                    @php
                                        $isOwned = $ownedCourseIds->contains($course->id);
                                        $reviews = $course->reviews ?? collect();
                                        $avgRating = $reviews->count() ? round($reviews->avg('rating'), 1) : null;
                                    @endphp
                                    <div class="d-flex gap-3 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                        <a href="{{ route('courses.show', $course->id) }}" class="flex-shrink-0" style="width:84px;">
                                            <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}" class="rounded-2 w-100" style="height:56px;object-fit:cover;">
                                        </a>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <div>
                                                    <a href="{{ route('courses.show', $course->id) }}" class="fw-bold text-dark text-decoration-none d-block" style="font-size:13px;">
                                                        {{ $course->title }}
                                                    </a>
                                                    <small class="text-muted">
                                                        @if($course->instructor) {{ $course->instructor->name }} &bull; @endif
                                                        {{ ucfirst($course->difficulty ?? 'Beginner') }}
                                                        @if($avgRating) &bull; ★ {{ $avgRating }} ({{ $reviews->count() }}) @endif
                                                    </small>
                                                </div>
                                                @if($isOwned)
                                                    <span class="badge bg-success rounded-pill" style="font-size:10px;">Enrolled</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Sticky Purchase Card --}}
                <div class="col-lg-4">
                    <aside class="lmsout-bd-sidebar">
                        <div class="mb-2">
                            <span class="fw-extrabold text-primary" style="font-size:24px;font-weight:800;">{{ currency_format($bundle->price) }}</span>
                            <div class="text-muted" style="font-size:11.5px;"><i class="fa-solid fa-shield-halved me-1"></i> One-time payment &bull; Lifetime access</div>
                        </div>

                        @if($alreadyOwnsAll)
                            <div class="alert alert-success text-center mb-3 py-2 small">
                                <i class="fa-solid fa-circle-check me-1"></i> You already own all courses in this bundle!
                            </div>
                        @else
                            @auth
                                <a href="{{ route('bundles.checkout', $bundle->id) }}" class="btn btn-primary w-100 fw-bold mb-2" style="border-radius:10px;">
                                    <i class="fa-solid fa-bag-shopping me-1"></i> Enroll in Bundle
                                </a>
                            @else
                                <a href="{{ route('login', ['redirect' => route('bundles.show', $bundle->id)]) }}" class="btn btn-primary w-100 fw-bold mb-2" style="border-radius:10px;">
                                    <i class="fa-solid fa-right-to-bracket me-1"></i> Login to Enroll
                                </a>
                            @endauth
                        @endif

                        <hr class="my-2">
                        <div class="text-uppercase fw-bold text-muted mb-2" style="font-size:10.5px;letter-spacing:0.06em;">THIS BUNDLE INCLUDES</div>
                        <ul class="list-unstyled mb-2 small text-secondary d-flex flex-column gap-1">
                            <li><i class="fa-solid fa-circle-check text-success me-2"></i> {{ $bundle->courses->count() }} complete courses</li>
                            <li><i class="fa-solid fa-infinity text-primary me-2"></i> Full lifetime access</li>
                            <li><i class="fa-solid fa-award text-warning me-2"></i> Certificates of completion</li>
                        </ul>

                        <hr class="my-2">
                        <div class="text-uppercase fw-bold text-muted mb-2" style="font-size:10.5px;letter-spacing:0.06em;">COURSES INCLUDED</div>
                        <div class="d-flex flex-column gap-2" style="max-height:150px;overflow-y:auto;">
                            @foreach($bundle->courses as $course)
                                <a href="{{ route('courses.show', $course->id) }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                                    <img src="{{ $course->thumbnail }}" class="rounded-1 flex-shrink-0" style="width:38px;height:26px;object-fit:cover;" alt="">
                                    <span class="text-truncate" style="font-size:12px;">{{ $course->title }}</span>
                                </a>
                            @endforeach
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const overlay = document.getElementById('outBundlePosterOverlay');
    const watermark = document.getElementById('outBundleWatermark');
    const video = document.getElementById('outBundleVideoEl');
    if (overlay) {
        const activate = function () {
            if (video) {
                video.playsInline = true;
                video.setAttribute('playsinline', '');
                video.setAttribute('webkit-playsinline', '');
                video.setAttribute('x5-playsinline', 'true');
                video.setAttribute('x5-video-player-type', 'h5');
                overlay.classList.add('d-none');
                if (watermark) watermark.classList.remove('d-none');
                video.classList.remove('d-none');
                video.play().catch(() => {});
            } else {
                document.getElementById('bdTabCoursesBtn')?.click();
            }
        };
        overlay.addEventListener('click', activate);
        overlay.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                activate();
            }
        });
    }
});
</script>
@endpush
@endsection
