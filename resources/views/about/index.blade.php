@extends('layouts.app')

@section('content')
    <div class="lmsout-page-wrap">
        <div class="container">
            <div class="lmsout-surface-card p-4 p-md-5">
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 pb-3 border-bottom">
                    <div style="max-width: 720px;">
                        <div class="lmsout-inner-header__eyebrow">OUR PLATFORM</div>
                        <h1 class="fw-bold mb-2" style="font-size: 26px; color: #0f172a;">Digital Campus</h1>
                        <p class="text-muted mb-0" style="font-size: 14.5px; line-height: 1.65;">
                            Committed to helping every online learner master the digital tools, skills and habits needed to succeed in open and distance learning.
                        </p>
                    </div>
                    <a href="{{ route('courses') }}" class="btn btn-sm btn-primary px-4 py-2 fw-semibold" style="background: var(--theme, #013BA6); border-color: var(--theme, #013BA6); border-radius: 10px;">
                        Explore Courses <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>

                @php
                    $platformPillars = [
                        [
                            'icon' => 'fa-solid fa-laptop-mobile',
                            'title' => 'Learn anytime, anywhere',
                            'desc' => 'Access course modules, videos and resources online, on a computer or a mobile phone.',
                        ],
                        [
                            'icon' => 'fa-solid fa-list-check',
                            'title' => 'Step-by-step guided modules',
                            'desc' => 'Short, practical lessons that take you from your first login to studying with confidence.',
                        ],
                        [
                            'icon' => 'fa-solid fa-puzzle-piece',
                            'title' => 'Interactive learning activities',
                            'desc' => 'Quizzes, discussion forums and hands-on tasks that build real digital skills.',
                        ],
                        [
                            'icon' => 'fa-solid fa-chart-line',
                            'title' => 'Self-paced progress tracking',
                            'desc' => 'Follow your progress through each module and pick up where you left off.',
                        ],
                        [
                            'icon' => 'fa-solid fa-chalkboard-user',
                            'title' => 'Instructor support and guidance',
                            'desc' => 'Welcome videos, announcements and facilitator support throughout the course.',
                        ],
                    ];
                @endphp

                <div class="row g-3 justify-content-center">
                    @foreach ($platformPillars as $pillar)
                        <div class="col-lg-4 col-md-6">
                            <div class="p-4 rounded-3 h-100" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3"
                                     style="width: 42px; height: 42px; background: rgba(1, 59, 166, 0.1); color: var(--theme, #013BA6); font-size: 16px;">
                                    <i class="{{ $pillar['icon'] }}"></i>
                                </div>
                                <h2 class="fw-bold mb-2" style="font-size: 15.5px; color: #0f172a;">
                                    {{ $pillar['title'] }}
                                </h2>
                                <p class="text-muted mb-0" style="font-size: 13px; line-height: 1.55;">
                                    {{ $pillar['desc'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
