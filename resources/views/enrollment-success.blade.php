@extends('layouts.app')

@section('content')
    <script>
        if (window.top && window.top !== window.self) {
            window.top.location.href = window.location.href;
        }
    </script>

    @php
        $isApproved = $enrollment->isApproved();
        $unlockedTopic = $enrollment->course_topic_id ? \App\Models\CourseTopic::find($enrollment->course_topic_id) : null;
    @endphp

    <section class="py-4 py-md-5" style="background: #f8fafc; min-height: 62vh;">
        <div class="container">
            <div class="mx-auto bg-white border shadow-sm overflow-hidden" style="max-width: 680px; border-radius: 16px; border-color: #e2e8f0 !important;">
                {{-- Compact Status Header --}}
                <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2"
                     style="background: {{ $isApproved ? '#f0fdf4' : '#fffbeb' }}; border-color: {{ $isApproved ? '#bbf7d0' : '#fde68a' }} !important;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                             style="width: 42px; height: 42px; background: {{ $isApproved ? '#16a34a' : '#d97706' }}; color: #fff; font-size: 18px;">
                            <i class="fa-solid {{ $isApproved ? 'fa-check' : 'fa-clock' }}"></i>
                        </div>
                        <div>
                            <h1 class="h5 fw-bold mb-0 text-dark" style="font-size: 17px;">
                                @if ($isApproved)
                                    {{ __('frontend.enrollment_successful_title') }}
                                @else
                                    {{ __('frontend.enrollment_request_submitted') }}
                                @endif
                            </h1>
                            <div class="small text-muted">
                                Reference #ENR-{{ $enrollment->id }} &bull; {{ $enrollment->created_at?->format('M d, Y H:i') }}
                            </div>
                        </div>
                    </div>
                    <span class="badge rounded-pill px-3 py-2"
                          style="font-size: 11px; background: {{ $isApproved ? '#16a34a' : '#d97706' }}; color: #fff;">
                        {{ $isApproved ? 'Active & Unlocked' : 'Pending Verification' }}
                    </span>
                </div>

                <div class="p-4">
                    <p class="text-secondary mb-3" style="font-size: 14px; line-height: 1.55;">
                        @if ($bundle)
                            @if ($isApproved)
                                {{ __('frontend.congratulations_enrolled') }}
                                <strong class="text-dark">{{ $bundle->title }}</strong> bundle.
                            @else
                                Your enrollment request for <strong class="text-dark">{{ $bundle->title }}</strong> bundle
                                {{ __('frontend.submitted_successfully') }}
                            @endif
                        @else
                            @if ($isApproved)
                                {{ __('frontend.congratulations_enrolled') }}
                                <strong class="text-dark">{{ $enrollment->course->title }}</strong>@if ($unlockedTopic) — <strong class="text-primary">{{ $unlockedTopic->title }}</strong>@endif.
                            @else
                                {{ __('frontend.enrollment_request_for') }} <strong class="text-dark">{{ $enrollment->course->title }}</strong>@if ($unlockedTopic) (<strong class="text-primary">{{ $unlockedTopic->title }}</strong>)@endif {{ __('frontend.submitted_successfully') }}
                                @if ($enrollment->payment && $enrollment->payment->isOffline())
                                    {{ __('frontend.payment_pending_verification') }}
                                @endif
                            @endif
                        @endif
                    </p>

                    {{-- Bundle Courses List --}}
                    @if ($bundle && $bundleCourses->isNotEmpty())
                        <div class="border rounded-3 overflow-hidden mb-4" style="border-color: #e2e8f0 !important;">
                            <div class="px-3 py-2 bg-light border-bottom d-flex align-items-center justify-content-between small fw-semibold text-dark">
                                <span><i class="fa-solid fa-layer-group me-1 text-primary"></i> Courses Included ({{ $bundleCourses->count() }})</span>
                                @if ($enrollment->payment)
                                    <span class="text-success">{{ currency_format($enrollment->payment->amount) }}</span>
                                @endif
                            </div>
                            <div class="list-group list-group-flush">
                                @foreach ($bundleCourses as $bundleCourse)
                                    <div class="list-group-item d-flex align-items-center gap-3 py-2 px-3">
                                        <img src="{{ $bundleCourse->thumbnail }}"
                                             alt="{{ $bundleCourse->title }}"
                                             class="rounded flex-shrink-0"
                                             style="width: 52px; height: 38px; object-fit: cover;">
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="fw-semibold text-dark text-truncate" style="font-size: 13.5px;">{{ $bundleCourse->title }}</div>
                                            @if ($bundleCourse->instructor)
                                                <div class="small text-muted">{{ $bundleCourse->instructor->name }}</div>
                                            @endif
                                        </div>
                                        @if ($isApproved)
                                            <a href="{{ route('student.courses.access', $bundleCourse->id) }}"
                                               class="btn btn-sm btn-outline-primary py-1 px-2 fw-semibold" style="font-size: 12px;">
                                                Open <i class="fa-solid fa-arrow-right ms-1"></i>
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        {{-- Single Course / Single Module Summary --}}
                        <div class="d-flex align-items-center gap-3 p-3 rounded-3 border mb-4" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                            <img src="{{ $enrollment->course->thumbnail }}"
                                 alt="{{ $enrollment->course->title }}"
                                 class="rounded flex-shrink-0"
                                 style="width: 84px; height: 60px; object-fit: cover;">
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-dark mb-1" style="font-size: 14.5px;">{{ $enrollment->course->title }}</div>
                                @if ($unlockedTopic)
                                    <div class="small text-primary fw-semibold mb-1">
                                        <i class="fa-solid fa-cube me-1"></i>{{ $unlockedTopic->title }}
                                    </div>
                                @endif
                                <div class="d-flex flex-wrap align-items-center gap-3 small text-muted">
                                    @if ($enrollment->course->instructor)
                                        <span><i class="fa-regular fa-user me-1"></i>{{ $enrollment->course->instructor->name }}</span>
                                    @endif
                                    @if ($enrollment->payment)
                                        <span class="fw-semibold text-dark">
                                            <i class="fa-solid fa-receipt me-1 text-primary"></i>{{ __('frontend.amount_paid') }} {{ currency_format($enrollment->payment->amount) }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Clean Action Buttons --}}
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if ($isApproved && ! $bundle)
                            <a href="{{ route('student.courses.access', $enrollment->course->id) }}"
                               class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius: 10px; background: #013BA6; border-color: #013BA6; font-size: 13.5px;">
                                <i class="fa-solid fa-play me-1"></i>{{ __('frontend.access_course') }}
                            </a>
                        @endif
                        @if (Auth::check() && Auth::user()->role === 'student')
                            <a href="{{ route('student.my-courses') }}"
                               class="btn btn-outline-primary px-3 py-2 fw-semibold" style="border-radius: 10px; font-size: 13.5px;">
                                <i class="fa-solid fa-graduation-cap me-1"></i>My Courses
                            </a>
                        @endif
                        <a href="{{ route('courses') }}"
                           class="btn btn-outline-secondary px-3 py-2 fw-semibold" style="border-radius: 10px; font-size: 13.5px;">
                            {{ __('frontend.browse_more_courses') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
