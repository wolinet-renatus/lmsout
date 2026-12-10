@php use Illuminate\Support\Str; @endphp
@extends('layouts.app')

@section('content')
    <section class="lmsout-page-wrap">
        <div class="container">
            <!-- Clean Compact Header + Search & Filter Bar -->
            <div class="lmsout-inner-header mb-4">
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
                    <div>
                        <div class="lmsout-inner-header__eyebrow">EXPERT MENTORS &amp; FACULTY</div>
                        <h1 class="lmsout-inner-header__title mb-1">
                            Meet Our <span>{{ __('frontend.instructors') }}</span>
                        </h1>
                        <p class="lmsout-inner-header__sub mb-0">
                            {{ __('frontend.explore_instructor_desc') }}
                        </p>
                    </div>
                    <span class="badge rounded-pill px-3 py-2" style="background: rgba(1,59,166,0.08); color: var(--theme); font-size: 12.5px; font-weight: 600;">
                        {{ $instructors->total() }} {{ Str::plural('Instructor', $instructors->total()) }}
                    </span>
                </div>
            </div>

            <form method="GET" action="{{ route('instructors.index') }}" class="lmsout-surface-card p-3 mb-4" style="border-radius: 14px;">
                <div class="row g-2 align-items-center">
                    <div class="col-lg-5 col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>
                            <input type="text" name="search" class="form-control border-start-0"
                                   value="{{ $filters['search'] ?? '' }}"
                                   placeholder="Search by instructor name, specialization, or bio...">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <select name="specialization" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Specializations</option>
                            @foreach($specializations ?? [] as $spec)
                                <option value="{{ $spec }}" @selected(($filters['specialization'] ?? '') === $spec)>{{ $spec }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="popular" @selected(($filters['sort'] ?? 'popular') === 'popular')>Most Courses</option>
                            <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Name (A–Z)</option>
                            <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary flex-grow-1 fw-semibold" style="background: var(--theme); border-color: var(--theme);">
                            Filter
                        </button>
                        @if(!empty($filters['search']) || !empty($filters['specialization']) || (($filters['sort'] ?? 'popular') !== 'popular'))
                            <a href="{{ route('instructors.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset filters">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="row g-3">
                @forelse($instructors as $instructor)
                    @php
                        $stats = $instructor->stats;
                        $initials = collect(explode(' ', trim($instructor->name)))
                            ->filter()
                            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->take(2)
                            ->implode('');
                    @endphp
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <div class="lmsout-surface-card lmsout-surface-card--hover d-flex flex-column text-center h-100 p-3">
                            <div class="mb-2">
                                @if(!empty($instructor->display_avatar))
                                    <img src="{{ $instructor->display_avatar }}" alt="{{ $instructor->name }}"
                                         class="rounded-circle"
                                         style="width: 76px; height: 76px; object-fit: cover; border: 2px solid var(--theme); padding: 2px;">
                                @else
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold"
                                          style="width: 76px; height: 76px; background: var(--theme); font-size: 22px;">
                                        {{ $initials ?: 'IN' }}
                                    </span>
                                @endif
                            </div>

                            <h3 class="fw-bold mb-1" style="font-size: 15.5px; color: #0f172a;">
                                <a href="{{ route('instructors.show', $instructor) }}" class="text-dark text-decoration-none">
                                    {{ $instructor->name }}
                                </a>
                            </h3>
                            <p class="text-muted small mb-3" style="font-size: 12.5px;">
                                {{ $instructor->headline ?: 'Faculty & Instructor' }}
                            </p>

                            <div class="d-flex justify-content-around align-items-center py-2 px-2 rounded-3 mb-3 mt-auto"
                                 style="background: #f8fafc; border: 1px solid #f1f5f9; font-size: 12px; color: #475569;">
                                <span>
                                    <i class="fa-solid fa-book-open me-1" style="color: var(--theme);"></i>
                                    <strong>{{ $stats['courses'] }}</strong> {{ __('frontend.courses_count') }}
                                </span>
                                <span>
                                    <i class="fa-solid fa-user-group me-1" style="color: var(--theme-2);"></i>
                                    <strong>{{ number_format($stats['students']) }}</strong>
                                </span>
                                <span>
                                    <i class="fa-solid fa-star me-1 text-warning"></i>
                                    <strong>{{ ($stats['reviews'] ?? 0) > 0 && $stats['rating'] ? number_format($stats['rating'], 1) : 'New' }}</strong>
                                </span>
                            </div>

                            <a href="{{ route('instructors.show', $instructor) }}" class="lmsout-btn-outline w-100 py-2" style="font-size: 13px;">
                                View Profile <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="lmsout-surface-card text-center py-5">
                            <i class="fa-solid fa-chalkboard-user fa-3x text-muted mb-3"></i>
                            <h5 class="fw-bold mb-1">No instructors matched your search</h5>
                            <p class="text-muted small mb-3">Try clearing your search or selecting another specialization.</p>
                            <a href="{{ route('instructors.index') }}" class="btn btn-sm btn-outline-primary">Show All Instructors</a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if($instructors->hasPages())
                <div class="mt-5 d-flex justify-content-center">
                    {{ $instructors->links('vendor.pagination.stisla-default') }}
                </div>
            @endif
        </div>
    </section>
@endsection
