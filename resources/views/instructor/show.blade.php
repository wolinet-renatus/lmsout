@php use Illuminate\Support\Str; @endphp
@extends('layouts.app')

@section('content')
    <section class="lmsout-page-wrap">
        <div class="container">
            {{-- Compact Breadcrumb Strip (Zero Giant Hero) --}}
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb mb-0 small" style="background: transparent; padding: 0;">
                    <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none text-muted">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('instructors.index') }}" class="text-decoration-none text-muted">{{ __('frontend.instructors') }}</a></li>
                    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $instructor->name }}</li>
                </ol>
            </nav>

            {{-- Compact Profile Card --}}
            <div class="lmsout-surface-card p-3 p-md-4 mb-4" style="border-radius: 16px;">
                <div class="row g-4 align-items-center">
                    <div class="col-md-auto text-center text-md-start">
                        @php
                            $initials = collect(explode(' ', trim($instructor->name)))
                                ->filter()
                                ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->take(2)
                                ->implode('');
                        @endphp
                        @if(!empty($instructor->display_avatar))
                            <img src="{{ $instructor->display_avatar }}" alt="{{ $instructor->name }}"
                                 class="rounded-circle shadow-sm"
                                 style="width: 108px; height: 108px; object-fit: cover; border: 3px solid var(--theme); padding: 2px;">
                        @else
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold shadow-sm"
                                  style="width: 108px; height: 108px; background: var(--theme); font-size: 32px;">
                                {{ $initials ?: 'IN' }}
                            </span>
                        @endif
                    </div>

                    <div class="col-md">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h1 class="fw-bold mb-0" style="font-size: 24px; color: #0f172a;">{{ $instructor->name }}</h1>
                                    @if ($instructor->years_experience)
                                        <span class="badge rounded-pill px-2 py-1" style="background: rgba(1,59,166,0.09); color: var(--theme); font-size: 11.5px; font-weight: 600;">
                                            {{ $instructor->years_experience }} {{ Str::plural('Yr', (int) $instructor->years_experience) }} Experience
                                        </span>
                                    @endif
                                </div>
                                <p class="text-muted mb-0" style="font-size: 14px;">{{ $instructor->headline }}</p>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if ($instructor->facebook)
                                    <a href="{{ $instructor->facebook }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-circle" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;"><i class="fab fa-facebook-f"></i></a>
                                @endif
                                @if ($instructor->linkedin)
                                    <a href="{{ $instructor->linkedin }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-circle" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;"><i class="fa-brands fa-linkedin-in"></i></a>
                                @endif
                                @if ($instructor->twitter)
                                    <a href="{{ $instructor->twitter }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-circle" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;"><i class="fab fa-twitter"></i></a>
                                @endif
                                @if ($instructor->youtube)
                                    <a href="{{ $instructor->youtube }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-circle" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;"><i class="fab fa-youtube"></i></a>
                                @endif

                                @auth
                                    <a href="{{ route('student.messages.show', $instructor->id) }}" class="btn btn-sm btn-primary fw-semibold px-3" style="background: var(--theme); border-color: var(--theme); border-radius: 8px;">
                                        <i class="fa-solid fa-comment-dots me-1"></i> {{ __('frontend.message') }} {{ Str::before($instructor->name, ' ') }}
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="btn btn-sm btn-primary fw-semibold px-3" style="background: var(--theme); border-color: var(--theme); border-radius: 8px;">
                                        <i class="fa-solid fa-comment-dots me-1"></i> {{ __('frontend.message') }} {{ Str::before($instructor->name, ' ') }}
                                    </a>
                                @endauth
                            </div>
                        </div>

                        @if ($instructor->bio)
                            <p class="text-secondary small mb-3" style="line-height: 1.55;">{{ $instructor->bio }}</p>
                        @endif

                        {{-- Compact Stats & Contact Row --}}
                        <div class="d-flex flex-wrap align-items-center gap-3 pt-2 border-top" style="font-size: 13px;">
                            <span class="px-2 py-1 rounded bg-light border">
                                <i class="fa-solid fa-book-open me-1" style="color: var(--theme);"></i>
                                <strong>{{ $instructor->stats['courses'] }}</strong> {{ __('frontend.courses_count') }}
                            </span>
                            <span class="px-2 py-1 rounded bg-light border">
                                <i class="fa-solid fa-user-group me-1" style="color: var(--theme-2);"></i>
                                <strong>{{ number_format($instructor->stats['students']) }}</strong> {{ __('frontend.total_students') }}
                            </span>
                            <span class="px-2 py-1 rounded bg-light border">
                                <i class="fa-solid fa-star me-1 text-warning"></i>
                                <strong>{{ ($instructor->stats['reviews'] ?? 0) > 0 && $instructor->stats['rating'] ? number_format($instructor->stats['rating'], 1) : 'New' }}</strong>
                                <span class="text-muted">({{ number_format($instructor->stats['reviews']) }})</span>
                            </span>
                            @if ($instructor->contact['email'])
                                <a href="mailto:{{ $instructor->contact['email'] }}" class="text-muted text-decoration-none ms-md-auto">
                                    <i class="fas fa-envelope me-1"></i>{{ $instructor->contact['email'] }}
                                </a>
                            @endif
                            @if ($instructor->contact['phone'])
                                <a href="tel:{{ $instructor->contact['phone_link'] }}" class="text-muted text-decoration-none">
                                    <i class="fa-solid fa-phone me-1"></i>{{ $instructor->contact['phone'] }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($instructor->previous_experience || $instructor->certifications)
                    <div class="row g-3 mt-3 pt-3 border-top">
                        @if ($instructor->previous_experience)
                            <div class="{{ $instructor->certifications ? 'col-lg-7' : 'col-12' }}">
                                <h6 class="fw-bold mb-1" style="font-size: 13.5px; color: #0f172a;">{{ __('frontend.about_instructor') }}</h6>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">{{ $instructor->previous_experience }}</p>
                            </div>
                        @endif
                        @if ($instructor->certifications)
                            <div class="{{ $instructor->previous_experience ? 'col-lg-5' : 'col-12' }}">
                                <h6 class="fw-bold mb-1" style="font-size: 13.5px; color: #0f172a;">{{ __('frontend.certifications') }}</h6>
                                <ul class="list-unstyled small text-muted mb-0">
                                    @foreach (preg_split("/\r?\n/", $instructor->certifications) as $certification)
                                        @if (trim($certification) !== '')
                                            <li class="mb-1"><i class="fa-solid fa-circle-check text-success me-1"></i>{{ trim($certification) }}</li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Courses Taught by Instructor (Paginated, Clean Thumbnails) --}}
            <div class="mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="fw-bold mb-0" style="font-size: 19px; color: #0f172a;">
                        Courses by {{ Str::words($instructor->name, 2, '') }}
                    </h2>
                    <span class="text-muted small">{{ $courses->total() }} {{ Str::plural('course', $courses->total()) }}</span>
                </div>

                @if ($courses->count() > 0)
                    <div class="row g-3">
                        @foreach ($courses as $course)
                            @php
                                $rating = $course->reviews_count > 0 ? (float) ($course->average_rating ?? 0) : 0;
                                $isFree = $course->pricing_model === 'free' || ((float) ($course->regular_price ?? 0) <= 0 && (float) ($course->sale_price ?? 0) <= 0);
                            @endphp
                            <div class="col-xl-4 col-md-6">
                                <div class="lmsout-surface-card lmsout-surface-card--hover d-flex flex-column h-100 p-0 overflow-hidden" style="border-radius: 14px;">
                                    <a href="{{ route('courses.show', $course) }}" class="d-block" style="aspect-ratio: 16/9; overflow: hidden; background: #0f172a;">
                                        <img src="{{ $course->display_image }}" alt="{{ $course->title }}"
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    </a>
                                    <div class="p-3 d-flex flex-column flex-grow-1">
                                        @if ($course->category)
                                            <div class="text-muted mb-1" style="font-size: 11.5px; font-weight: 600; color: var(--theme) !important;">
                                                {{ $course->category }}
                                            </div>
                                        @endif
                                        <h3 class="fw-bold mb-2" style="font-size: 15px; line-height: 1.35;">
                                            <a href="{{ route('courses.show', $course) }}" class="text-dark text-decoration-none">
                                                {{ $course->title }}
                                            </a>
                                        </h3>

                                        <div class="d-flex align-items-center justify-content-between text-muted small mt-auto pt-2 border-top" style="font-size: 12px;">
                                            <div class="d-flex align-items-center gap-3">
                                                <span><i class="fa-regular fa-user me-1"></i>{{ number_format($course->students_count) }}</span>
                                                <span>
                                                    <i class="fa-solid fa-star text-warning me-1"></i>{{ $course->reviews_count > 0 ? number_format($rating, 1) : 'New' }}
                                                </span>
                                            </div>
                                            <span class="fw-bold" style="color: var(--theme); font-size: 13.5px;">
                                                @if ($isFree)
                                                    {{ __('frontend.free') }}
                                                @else
                                                    {{ currency_format($course->sale_price && (float) $course->sale_price > 0 ? $course->sale_price : $course->regular_price) }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($courses->hasPages())
                        <div class="mt-4 d-flex justify-content-center">
                            {{ $courses->links('vendor.pagination.stisla-default') }}
                        </div>
                    @endif
                @else
                    <div class="lmsout-surface-card text-center py-4 text-muted small">
                        No published courses available for this instructor yet.
                    </div>
                @endif
            </div>

            {{-- Compact Recent Reviews --}}
            @if ($recentReviews->isNotEmpty())
                <div class="mt-4">
                    <h2 class="fw-bold mb-3" style="font-size: 19px; color: #0f172a;">{{ __('frontend.recent_reviews') }}</h2>
                    <div class="row g-3">
                        @foreach ($recentReviews as $review)
                            <div class="col-md-6 col-lg-4">
                                <div class="lmsout-surface-card p-3 h-100 d-flex flex-column" style="border-radius: 14px;">
                                    <div class="mb-2" style="font-size: 12px;">
                                        @for ($i = 0; $i < 5; $i++)
                                            <i class="fa-solid fa-star {{ $i < $review->rating ? 'text-warning' : 'text-muted opacity-25' }}"></i>
                                        @endfor
                                    </div>
                                    <p class="small text-dark mb-3 flex-grow-1" style="line-height: 1.5;">
                                        “{{ Str::limit($review->comment, 180) }}”
                                    </p>
                                    <div class="d-flex align-items-center gap-2 pt-2 border-top">
                                        <img src="{{ $review->student_avatar }}" alt="{{ $review->user->name ?? 'Student' }}"
                                             class="rounded-circle" width="34" height="34" style="object-fit: cover;">
                                        <div class="min-w-0">
                                            <div class="fw-semibold small text-dark text-truncate">{{ $review->user->name ?? 'Student' }}</div>
                                            <div class="text-muted text-truncate" style="font-size: 11px;">{{ $review->course->title ?? 'Course' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
