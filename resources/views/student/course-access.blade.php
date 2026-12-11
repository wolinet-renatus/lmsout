@extends('layouts.student')

@push('styles')
    <link href="{{ asset('assets/front/css/video-js.css') }}" rel="stylesheet" />
    <style>
        header, .header-top, .main-header, footer, .footer-section, #back-top, .mouseCursor, .header-2, .mean__menu-wrapper {
            display: none !important;
        }
        main {
            padding: 0 !important;
            margin: 0 !important;
        }
        .course-access-fullscreen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: 99999;
            background: #fff;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .course-access-main-container {
            display: flex;
            flex: 1;
            height: calc(100vh - 65px);
            overflow: hidden;
            position: relative;
        }
        .forum-view-wrapper {
            height: calc(100vh - 65px) !important;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch;
        }
        
        .course-header-center {
            display: flex;
            justify-content: center;
            flex-grow: 1;
        }
        .course-header-tabs {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            background: rgba(255,255,255,0.15);
            border-radius: 30px;
            padding: 4px;
        }
        .course-header-tabs li {
            margin: 0;
        }
        .course-header-tabs a {
            display: block;
            padding: 6px 18px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        .course-header-tabs a:hover {
            color: #fff;
            background: rgba(255,255,255,0.05);
        }
        .course-header-tabs li.active a {
            background: #fff;
            color: var(--theme);
        }
        
        /* Premium Forum UI Styles */
        .forum-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
            margin-bottom: 20px;
            background: #fff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .forum-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.06);
        }
        .forum-badge-pinned {
            background: #fff3cd;
            color: #856404;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
        }
        .forum-badge-announcement {
            background: #cce5ff;
            color: #004085;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
        }
        .forum-btn-like {
            color: #6c757d;
            border: 1px solid #dee2e6;
            background: none;
            border-radius: 20px;
            padding: 4px 15px;
            font-size: 12px;
            transition: all 0.2s;
        }
        .forum-btn-like:hover {
            background: #f8f9fa;
        }
        .forum-btn-like.liked {
            background: #e2f0fd;
            color: #007bff;
            border-color: #b8daff;
        }
        .forum-post-meta {
            font-size: 12px;
            color: #6c757d;
        }
        .reply-card {
            border-left: 3px solid #dee2e6;
            background: #fdfdfd;
        }
        .reply-card.moderator-reply {
            border-left: 3px solid var(--theme);
            background: #f8fbff;
        }
    </style>
@endpush

@section('content')
    <!-- Course Access Full Screen -->
    <div class="course-access-fullscreen">
        <!-- Course Header Bar -->
        <div class="course-header-bar">
            <div class="course-header-left">
                <button class="sidebar-toggle-btn" id="sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="course-header-item-info">
                    @if ($currentItemType === 'lesson')
                        <i id="current-item-icon" class="fas fa-play-circle course-header-play-icon"></i>
                    @elseif($currentItemType === 'quiz')
                        <i id="current-item-icon" class="fas fa-question-circle course-header-play-icon"></i>
                    @else
                        <i id="current-item-icon" class="fas fa-file-alt course-header-play-icon"></i>
                    @endif
                    <span id="current-item-title"
                        class="course-header-title">{{ $currentItem->title ?? __('student.loading') }}</span>
                    <span id="current-item-duration" class="course-header-duration" style="{{ $currentItemDurationFormatted ? '' : 'display:none;' }}">{{ $currentItemDurationFormatted ? '(' . $currentItemDurationFormatted . ' min)' : '' }}</span>
                </div>
            </div>
            
            <div class="course-header-center">
                <ul class="course-header-tabs">
                    <li class="active" id="tab-learning"><a href="javascript:void(0)" onclick="switchTab('learning')"><i class="fas fa-graduation-cap"></i> {{ __('student.curriculum') ?? 'Curriculum' }}</a></li>
                    <li id="tab-forum"><a href="javascript:void(0)" onclick="switchTab('forum')"><i class="fas fa-comments"></i> {{ __('student.discussion_forum') ?? 'Forum' }}</a></li>
                    <li id="tab-gradebook"><a href="javascript:void(0)" onclick="switchTab('gradebook')"><i class="fas fa-chart-bar"></i> {{ __('Grades & Progress') }}</a></li>
                </ul>
            </div>

            <div class="course-header-right d-flex align-items-center gap-3">
                @php
                    $summary = $progressSummary ?? ['completed_items' => 0, 'total_items' => 0, 'percentage' => 0];
                @endphp
                <div class="d-none d-md-flex align-items-center gap-2 px-3 py-1 rounded-pill" style="background: rgba(255, 255, 255, 0.12); min-width: 170px;">
                    <div class="progress flex-grow-1" style="height: 6px; width: 72px; background: rgba(255,255,255,0.2);">
                        <div id="course-progress-bar" class="progress-bar bg-success" role="progressbar" style="width: {{ $summary['percentage'] }}%;" aria-valuenow="{{ $summary['percentage'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <span id="course-progress-text" class="small text-white fw-semibold" style="white-space: nowrap;">{{ $summary['completed_items'] }}/{{ $summary['total_items'] }} ({{ $summary['percentage'] }}%)</span>
                </div>
                <a href="{{ route('student.my-courses') }}" class="course-header-link">
                    <i class="fas fa-arrow-left"></i> {{ __('student.go_to_course_home') }}
                </a>
            </div>
        </div>

        <!-- Main Container -->
        <div class="course-access-main-container">
            <!-- Learning View (Sidebar + Main Content) -->
            <div class="learning-view-wrapper" id="learning-view-wrapper" style="display: flex; width: 100%; height: 100%;">
                <!-- Sidebar -->
                <div class="course-sidebar-wrapper" id="course-sidebar-wrapper">
                    <div class="course-sidebar" id="course-sidebar">
                        @include('student.course-access.partials.sidebar')
                    </div>
                </div>

                <!-- Main Content -->
                <div class="course-main-content-wrapper" id="main-content-wrapper">
                    <div class="course-main-content" id="main-content">
                        @if (isset($isCompleted) && $isCompleted)
                            <div style="margin-bottom: 30px;">
                                @include('student.course-access.partials.completion-notice', [
                                    'course' => $course,
                                ])
                            </div>
                        @endif

                        @if (!$currentItem)
                            <div class="card border-0 shadow-sm p-5 text-center" style="border-radius: 16px;">
                                <div class="mb-3 text-muted" style="font-size: 2.5rem;"><i class="fas fa-book-open"></i></div>
                                <h4 class="fw-bold mb-2">Course Curriculum Coming Soon</h4>
                                <p class="text-muted mb-0">No lessons, quizzes, or assignments have been published in this course yet. Please check back shortly.</p>
                            </div>
                        @elseif ($currentItemType === 'lesson')
                            @include('student.course-access.partials.lesson-content', [
                                'lesson' => $currentItem,
                                'progress' => $userProgress[$currentItem->id] ?? null,
                                'videoData' => $initialLessonVideoData ?? null,
                            ])
                        @elseif($currentItemType === 'quiz')
                            @if ($initialQuizPassed ?? false)
                                @include(
                                    'student.course-access.partials.quiz-results',
                                    $initialQuizResultsData ?? []
                                )
                            @else
                                @include('student.course-access.partials.quiz-content', [
                                    'quiz' => $currentItem,
                                    'previousAttempt' => $userQuizAttempts[$currentItem->id] ?? null,
                                    'activeAttempt' => $initialQuizActiveAttempt ?? null,
                                    'savedAnswers' => $initialQuizSavedAnswers ?? collect(),
                                ])
                            @endif
                        @else
                            @include('student.course-access.partials.assignment-content', [
                                'assignment' => $currentItem,
                                'submission' => $userAssignmentSubmissions[$currentItem->id] ?? null,
                                'submissionData' => $initialAssignmentSubmissionData ?? null,
                            ])
                        @endif
                    </div>
                </div>
            </div>

            <!-- Forum View Wrapper -->
            <div class="forum-view-wrapper" id="forum-view-wrapper" style="display: none; width: 100%; height: 100%; overflow-y: auto; background: #f8f9fa;">
                <div class="container-fluid py-4 px-md-5" style="max-width: 1200px;">
                    <div id="forum-container">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-2">{{ __('student.loading_discussions') ?? 'Loading discussions...' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grades & Progress View Wrapper -->
            <div class="forum-view-wrapper" id="gradebook-view-wrapper" style="display: none; width: 100%; height: 100%; overflow-y: auto; background: #f8f9fa;">
                <div class="container-fluid py-4 px-md-5" style="max-width: 1100px;">
                    @php $gb = $gradebook ?? ['rows' => [], 'earned_xp' => 0, 'total_xp' => 0, 'certificate_ready' => false]; @endphp
                    <div class="row g-3 mb-4">
                        <div class="col-md-4"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Course Completion</div><div class="h4 fw-bold text-primary mb-0">{{ $summary['percentage'] ?? 0 }}%</div></div></div>
                        <div class="col-md-4"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Points Earned</div><div class="h4 fw-bold text-success mb-0">{{ $gb['earned_xp'] ?? 0 }} / {{ $gb['total_xp'] ?? 0 }} pts</div></div></div>
                        <div class="col-md-4"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Certificate Status</div><div class="h5 fw-bold mb-0">{{ !empty($gb['certificate_ready']) ? 'Cleared & Available ✓' : 'In Progress' }}</div></div></div>
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white fw-bold"><i class="fas fa-award text-primary me-2"></i>Course Grades &amp; Progress</div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light"><tr><th>Module</th><th>Activity</th><th>Type</th><th>Score</th><th>Status</th><th>Points</th></tr></thead>
                                <tbody>
                                    @forelse ($gb['rows'] ?? [] as $row)
                                        <tr>
                                            <td class="small text-muted">{{ $row['module'] }}</td>
                                            <td class="fw-semibold">{{ $row['title'] }}</td>
                                            <td class="small">{{ $row['category'] }}</td>
                                            <td><strong>{{ $row['score'] }}</strong></td>
                                            <td><span class="badge {{ str_contains($row['status'], 'Pass') || str_contains($row['status'], 'Complet') || str_contains($row['status'], 'Grad') ? 'bg-success' : 'bg-secondary' }}">{{ $row['status'] }}</span></td>
                                            <td class="small fw-semibold text-primary">+{{ $row['xp'] }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted py-4">Complete lessons, interactive drills, quizzes, or assignments to see scores here.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Navigation Buttons -->
        <div class="floating-navigation-buttons">
            <button id="prev-btn" class="floating-nav-btn" title="{{ __('student.previous') }}">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button id="next-btn" class="floating-nav-btn" title="{{ __('student.next') }}">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/front/js/video.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/videojs-http-streaming.min.js') }}"></script>
        <script>
            const courseId = {{ $course->id }};
            let currentItemId = {{ $currentItem->id ?? 0 }};
            let currentItemType = '{{ $currentItemType }}';
            let currentNavigation = @json($navigation ?? []);
            let videoPlayer = null;
            
            function switchTab(tab) {
                $('#forum-view-wrapper, #gradebook-view-wrapper').hide();
                $('#tab-learning, #tab-forum, #tab-gradebook').removeClass('active');
                if (tab === 'learning') {
                    $('#learning-view-wrapper').css('display', 'flex');
                    $('.floating-navigation-buttons').show();
                    $('#tab-learning').addClass('active');
                } else if (tab === 'forum') {
                    $('#learning-view-wrapper').hide();
                    $('#forum-view-wrapper').show();
                    $('.floating-navigation-buttons').hide();
                    $('#tab-forum').addClass('active');
                    loadDiscussions();
                } else if (tab === 'gradebook') {
                    $('#learning-view-wrapper').hide();
                    $('#gradebook-view-wrapper').show();
                    $('.floating-navigation-buttons').hide();
                    $('#tab-gradebook').addClass('active');
                }
            }
        </script>
        <script src="{{ asset('assets/front/js/student/course-access.js') }}"></script>
    @endpush
@endsection
