@extends('layouts.admin')

@section('title', 'Course Details')
@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.courses.index') }}">Courses</a></div>
        <div class="breadcrumb-item">Course Details</div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/front/css/all.min.css') }}">
    <style>
        .out-admin-stat-card { border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; padding: 14px 16px; display: flex; align-items: center; gap: 12px; height: 100%; }
        .out-admin-stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
        .out-curr-filter-btn.active { background: #013BA6; color: #fff; border-color: #013BA6; }
        .out-curr-item { transition: background-color 0.15s ease; border: 1px solid #eef2f7; border-radius: 8px; padding: 10px 12px; background: #fff; }
        .out-curr-item:hover { background: #f8fbff; border-color: #cbd5e1; }
    </style>
@endpush

@section('main-content')
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <h4 class="mb-0 mr-2">Course Details</h4>
                        @if($course->engine_sync_status === 'synced' || $course->moodle_course_id)
                            <span class="badge badge-success"><i class="fa-solid fa-circle-check mr-1"></i>Engine Synced</span>
                        @else
                            <span class="badge badge-light border"><i class="fa-solid fa-server mr-1"></i>{{ ucfirst($course->engine_sync_status ?? 'Ready') }}</span>
                        @endif
                    </div>
                    <div class="card-header-action d-flex flex-wrap align-items-center" style="gap: 8px;">
                        <a href="{{ route('courses.show', $course->id) }}" target="_blank" class="btn btn-icon btn-outline-info">
                            <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i> Public View
                        </a>
                        <a href="{{ route('admin.courses.edit', $course->id) }}" class="btn btn-icon btn-primary">
                            <i class="fa-solid fa-pen-to-square mr-1"></i> Edit Course
                        </a>
                        <a href="{{ route('admin.courses.index') }}" class="btn btn-icon btn-secondary">
                            <i class="fa-solid fa-arrow-left mr-1"></i> Back to Courses
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Native Summary KPI Strip -->
                    <div class="row mb-4">
                        <div class="col-lg-3 col-md-6 mb-2">
                            <div class="out-admin-stat-card">
                                <div class="out-admin-stat-icon" style="background:#eff6ff;color:#013BA6;"><i class="fa-solid fa-layer-group"></i></div>
                                <div>
                                    <div class="small text-muted">Modules &amp; Lessons</div>
                                    <div class="h6 mb-0 font-weight-bold">{{ $course->topics->count() }} Modules &middot; {{ $lessonCount }} Lessons</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-2">
                            <div class="out-admin-stat-card">
                                <div class="out-admin-stat-icon" style="background:#fef3c7;color:#b45309;"><i class="fa-solid fa-clipboard-question"></i></div>
                                <div>
                                    <div class="small text-muted">Assessments</div>
                                    <div class="h6 mb-0 font-weight-bold">{{ $quizCount }} Quizzes &middot; {{ $assignmentCount }} Tasks</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-2">
                            <div class="out-admin-stat-card">
                                <div class="out-admin-stat-icon" style="background:#ecfdf5;color:#047857;"><i class="fa-solid fa-users"></i></div>
                                <div>
                                    <div class="small text-muted">Enrollments</div>
                                    <div class="h6 mb-0 font-weight-bold">{{ $course->enrollments->count() }} Learners</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-2">
                            <div class="out-admin-stat-card">
                                <div class="out-admin-stat-icon" style="background:#f5f3ff;color:#6d28d9;"><i class="fa-solid fa-clock"></i></div>
                                <div>
                                    <div class="small text-muted">Duration &amp; Delivery</div>
                                    <div class="h6 mb-0 font-weight-bold">{{ $totalDuration > 0 ? round($totalDuration / 60, 1) . 'h' : 'Self-Paced' }} &middot; {{ ucfirst(str_replace('_', ' ', $course->delivery_mode ?? 'online')) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Course Header -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            @if ($course->featured_image)
                                <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}"
                                    class="img-fluid rounded border shadow-sm" style="max-height: 280px; width: 100%; object-fit: cover;">
                            @else
                                <div class="rounded border d-flex flex-column align-items-center justify-content-center text-white"
                                    style="height: 240px; background: linear-gradient(135deg, #013BA6 0%, #0F172A 100%);">
                                    <i class="fa-solid fa-book-open fa-3x mb-2"></i>
                                    <span class="small font-weight-bold">OUT SCLMS COURSE</span>
                                </div>
                            @endif
                            @if ($course->intro_video_url)
                                <div class="mt-3 rounded overflow-hidden shadow-sm border" style="background:#0f172a;">
                                    <div class="px-2 py-1 d-flex justify-content-between align-items-center" style="background:#013BA6;color:#F4ED2D;font-size:11px;font-weight:700;">
                                        <span><i class="fa-solid fa-shield-halved mr-1"></i>OUT SCLMS OVERVIEW PLAYER</span>
                                        <span class="text-white font-weight-normal">{{ $course->intro_video_disk === 'rustfs_media' ? 'Vault Stream' : 'Direct Stream' }}</span>
                                    </div>
                                    <video src="{{ $course->intro_video_url }}" controls preload="metadata" style="width:100%;max-height:190px;display:block;background:#000;"></video>
                                </div>
                            @endif
                        </div>
                        <div class="col-md-8">
                            <h2 class="mb-3">{{ $course->title }}</h2>
                            <div class="mb-3">
                                <form action="{{ route('admin.courses.update-status', $course->id) }}" method="POST"
                                    class="status-form d-inline-block">
                                    @csrf
                                    @php
                                        $statusClasses = [
                                            'published' => 'bg-success text-white',
                                            'pending' => 'bg-warning text-dark',
                                            'draft' => 'bg-secondary text-white',
                                            'archived' => 'bg-dark text-white',
                                        ];
                                        $currentStatusClass = $statusClasses[$course->status] ?? '';
                                    @endphp
                                    <select name="status"
                                        class="form-control form-control-sm status-select d-inline-block {{ $currentStatusClass }}"
                                        style="min-width: 120px;" data-course-id="{{ $course->id }}"
                                        data-current-status="{{ $course->status }}"
                                        onchange="updateStatusColor(this); this.form.submit();">
                                        <option value="draft" {{ $course->status === 'draft' ? 'selected' : '' }}>Draft
                                        </option>
                                        <option value="pending" {{ $course->status === 'pending' ? 'selected' : '' }}>
                                            Pending</option>
                                        <option value="published" {{ $course->status === 'published' ? 'selected' : '' }}>
                                            Published</option>
                                        <option value="archived" {{ $course->status === 'archived' ? 'selected' : '' }}>
                                            Archived</option>
                                    </select>
                                </form>
                                @if ($course->category)
                                    <span class="badge badge-info ml-2"><i class="fa-solid fa-folder mr-1"></i>{{ $course->category }}</span>
                                @endif
                                @if ($course->subcategoryRelation)
                                    <span class="badge badge-light border ml-1"><i class="fa-solid fa-folder-tree mr-1 text-primary"></i>{{ $course->subcategoryRelation->name }}</span>
                                @endif
                                @if ($course->difficulty)
                                    <span class="badge badge-primary ml-1"><i class="fa-solid fa-signal mr-1"></i>{{ ucfirst($course->difficulty) }}</span>
                                @endif
                                @if ($course->is_live_course)
                                    <span class="badge badge-danger ml-1"><i class="fa-solid fa-tower-broadcast mr-1"></i>LIVE</span>
                                @endif
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <p class="mb-2"><strong>Instructor:</strong>
                                        @if ($course->instructor)
                                            {{ $course->instructor->name }}
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </p>
                                    <p class="mb-2"><strong>Pricing:</strong>
                                        @if ($course->pricing_model === 'free')
                                            <span class="badge badge-success">Free</span>
                                        @else
                                            @if ($course->sale_price)
                                                <strong>{{ $course->formatPrice($course->sale_price) }}</strong>
                                                <small
                                                    class="text-muted text-decoration-line-through ml-2">{{ $course->formatPrice($course->regular_price ?? 0) }}</small>
                                            @else
                                                <strong>{{ $course->formatPrice($course->regular_price ?? 0) }}</strong>
                                            @endif
                                            @if ($course->getPriceCurrencyCode() !== currency_code())
                                                <small class="text-muted ml-2">
                                                    (Base: {{ currency_format($course->sale_price ?: ($course->regular_price ?? 0), 2, 'code', $course->getPriceCurrencyCode(), $course->getPriceCurrencyCode(), false) }})
                                                </small>
                                            @endif
                                        @endif
                                    </p>
                                    <p class="mb-2"><strong>Language:</strong> {{ $course->language ?? 'N/A' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-2"><strong>Enrollments:</strong> {{ $course->enrollments->count() }}</p>
                                    <p class="mb-2"><strong>Lessons:</strong> {{ $lessonCount }}</p>
                                    <p class="mb-2"><strong>Quizzes:</strong> {{ $quizCount }}</p>
                                    <p class="mb-2"><strong>Assignments:</strong> {{ $assignmentCount }}</p>
                                    @if ($totalDuration > 0)
                                        <p class="mb-2"><strong>Duration:</strong> {{ round($totalDuration / 60, 1) }}
                                            hours</p>
                                    @endif
                                </div>
                            </div>
                            @if ($totalReviews > 0)
                                <div class="mb-3">
                                    <strong>Rating:</strong>
                                    <span class="text-warning">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="fas fa-star{{ $i <= round($averageRating) ? '' : '-o' }}"></i>
                                        @endfor
                                    </span>
                                    <span class="ml-2">{{ $averageRating }} ({{ $totalReviews }} reviews)</span>
                                </div>
                            @endif
                            @if ($course->deleted_date)
                                <div class="alert alert-warning mb-2">
                                    <i class="fas fa-archive"></i> This course was archived on
                                    {{ $course->deleted_date->format('M d, Y h:i A') }}
                                </div>
                            @endif
                            @if ($course->approval_reason)
                                <div class="alert alert-success mb-2">
                                    <strong><i class="fas fa-check-circle"></i> Approval Reason:</strong><br>
                                    {{ $course->approval_reason }}
                                </div>
                            @endif
                            @if ($course->rejection_reason)
                                <div class="alert alert-danger mb-0">
                                    <strong><i class="fas fa-times-circle"></i> Rejection Reason:</strong><br>
                                    {{ $course->rejection_reason }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="btn-group" role="group">
                                @if ($course->status === 'pending')
                                    <button type="button" class="btn btn-success approve-course-btn"
                                        data-course-id="{{ $course->id }}" data-course-title="{{ $course->title }}">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button type="button" class="btn btn-warning reject-course-btn"
                                        data-course-id="{{ $course->id }}" data-course-title="{{ $course->title }}">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                @endif
                                <form action="{{ route('admin.courses.sync-engine', $course->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-info">
                                        <i class="fas fa-sync-alt"></i> Sync Engine &amp; Media
                                    </button>
                                </form>
                                @if ($course->status !== 'archived')
                                    <form action="{{ route('admin.courses.destroy', $course->id) }}" method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Are you sure you want to archive this course?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">
                                            <i class="fas fa-archive"></i> Archive
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Tabs -->
                    <ul class="nav nav-tabs" id="courseTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="description-tab" data-toggle="tab" href="#description"
                                role="tab">Description</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="curriculum-tab" data-toggle="tab" href="#curriculum"
                                role="tab">Curriculum</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="instructor-tab" data-toggle="tab" href="#instructor"
                                role="tab">Instructor</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="reviews-tab" data-toggle="tab" href="#reviews"
                                role="tab">Reviews ({{ $totalReviews }})</a>
                        </li>
                    </ul>

                    <div class="tab-content" id="courseTabsContent">
                        <!-- Description Tab -->
                        <div class="tab-pane fade show active" id="description" role="tabpanel">
                            <div class="mt-4">
                                <h5>Description</h5>
                                <div class="mb-4">
                                    {!! $course->description ?? '<p class="text-muted">No description available.</p>' !!}
                                </div>

                                @if ($course->objectives)
                                    <h5 class="mt-4">What you'll learn in this course?</h5>
                                    <ul class="list-unstyled">
                                        @foreach (explode("\n", $course->objectives) as $objective)
                                            @if (trim($objective))
                                                <li class="mb-2">
                                                    <i class="fas fa-check-circle text-success mr-2"></i>
                                                    {{ trim($objective) }}
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                @endif

                                @if ($course->requirements)
                                    <h5 class="mt-4">Requirements</h5>
                                    <ul class="list-unstyled">
                                        @foreach (explode("\n", $course->requirements) as $requirement)
                                            @if (trim($requirement))
                                                <li class="mb-2">
                                                    <i class="fas fa-circle text-primary mr-2"
                                                        style="font-size: 8px;"></i>
                                                    {{ trim($requirement) }}
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                @endif

                                @if ($course->tags)
                                    <h5 class="mt-4">Tags</h5>
                                    <div>
                                        @foreach (explode(',', $course->tags) as $tag)
                                            @if (trim($tag))
                                                <span class="badge badge-secondary mr-2">{{ trim($tag) }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif

                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <p><strong>Visibility:</strong> {{ ucfirst($course->visibility) }}</p>
                                        <p><strong>Public Course:</strong> {{ $course->public_course ? 'Yes' : 'No' }}</p>
                                        @if ($course->max_students)
                                            <p><strong>Max Students:</strong> {{ $course->max_students }}</p>
                                        @endif
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Created:</strong> {{ $course->created_at->format('M d, Y h:i A') }}</p>
                                        <p><strong>Updated:</strong> {{ $course->updated_at->format('M d, Y h:i A') }}</p>
                                        @if ($course->schedule_enabled && $course->schedule_date)
                                            <p><strong>Scheduled Date:</strong>
                                                {{ $course->schedule_date->format('M d, Y h:i A') }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Curriculum Tab -->
                        <div class="tab-pane fade" id="curriculum" role="tabpanel">
                            <div class="mt-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
                                    <h5 class="mb-0"><i class="fa-solid fa-sitemap text-primary mr-2"></i>Course Curriculum</h5>
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                        <div class="input-group input-group-sm" style="width: 240px;">
                                            <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span></div>
                                            <input type="search" id="adminCurriculumSearch" class="form-control" placeholder="Filter lessons, quizzes, tasks...">
                                        </div>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button" class="btn btn-outline-secondary out-curr-filter-btn active" data-curr-filter="all">All</button>
                                            <button type="button" class="btn btn-outline-secondary out-curr-filter-btn" data-curr-filter="video"><i class="fa-solid fa-video mr-1"></i>Video</button>
                                            <button type="button" class="btn btn-outline-secondary out-curr-filter-btn" data-curr-filter="rich"><i class="fa-solid fa-file-lines mr-1"></i>Rich</button>
                                            <button type="button" class="btn btn-outline-secondary out-curr-filter-btn" data-curr-filter="interactive"><i class="fa-solid fa-puzzle-piece mr-1"></i>Interactive</button>
                                            <button type="button" class="btn btn-outline-secondary out-curr-filter-btn" data-curr-filter="quiz"><i class="fa-solid fa-circle-question mr-1"></i>Quiz</button>
                                            <button type="button" class="btn btn-outline-secondary out-curr-filter-btn" data-curr-filter="assignment"><i class="fa-solid fa-clipboard-check mr-1"></i>Task</button>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnToggleAllCurr">
                                            <i class="fa-solid fa-up-right-and-down-left-from-center mr-1"></i>Expand All
                                        </button>
                                    </div>
                                </div>

                                @if ($course->topics->count() > 0)
                                    <div class="accordion" id="curriculumAccordion">
                                        @foreach ($course->topics as $index => $topic)
                                            <div class="card mb-2 border shadow-none out-curr-topic">
                                                <div class="card-header bg-light py-2" id="heading{{ $topic->id }}">
                                                    <div class="d-flex justify-content-between align-items-center w-100">
                                                        <button class="btn btn-link font-weight-bold text-dark p-0 text-left" type="button"
                                                            data-toggle="collapse"
                                                            data-target="#collapse{{ $topic->id }}"
                                                            aria-expanded="{{ $index === 0 ? 'true' : 'false' }}">
                                                            <i class="fa-solid fa-chevron-{{ $index === 0 ? 'down' : 'right' }} mr-2 text-primary"></i>
                                                            {{ $topic->title }}
                                                        </button>
                                                        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                                            <span class="badge badge-light border">{{ $topic->xp_points ?? 20 }} XP</span>
                                                            @if (!empty($topic->unlock_rule['type']))
                                                                <span class="badge badge-warning"><i class="fa-solid fa-lock mr-1"></i>Conditional</span>
                                                            @endif
                                                            <span class="badge badge-info">
                                                                {{ $topic->lessons->count() }} Lessons &middot;
                                                                {{ $topic->quizzes->count() }} Quizzes &middot;
                                                                {{ $topic->assignments->count() }} Assignments
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div id="collapse{{ $topic->id }}"
                                                    class="collapse out-curr-collapse {{ $index === 0 ? 'show' : '' }}"
                                                    aria-labelledby="heading{{ $topic->id }}">
                                                    <div class="card-body py-3">
                                                        @if ($topic->description)
                                                            <p class="mb-3 text-muted small">{{ $topic->description }}</p>
                                                        @endif
                                                        <div class="d-flex flex-column" style="gap: 8px;">
                                                            @foreach ($topic->lessons as $lesson)
                                                                @php
                                                                    $lType = $lesson->lesson_type ?: ($lesson->video_type ?: 'video');
                                                                    $filterCat = in_array($lType, ['interactive', 'h5p', 'moodle', 'checklist', 'table', 'board', 'forum'], true) || in_array($lesson->video_type, ['interactive', 'moodle'], true)
                                                                        ? 'interactive'
                                                                        : ($lType === 'rich_page' ? 'rich' : 'video');
                                                                @endphp
                                                                <div class="out-curr-item d-flex align-items-center justify-content-between flex-wrap" data-curr-kind="{{ $filterCat }}" data-curr-text="{{ strtolower($lesson->title) }}">
                                                                    <div>
                                                                        <i class="fa-solid {{ $filterCat === 'interactive' ? 'fa-puzzle-piece text-info' : ($filterCat === 'rich' ? 'fa-file-lines text-primary' : 'fa-circle-play text-success') }} mr-2"></i>
                                                                        <strong>{{ $lesson->title }}</strong>
                                                                        @if ($lesson->duration)
                                                                            <span class="text-muted small ml-2">({{ $lesson->duration }} min)</span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="d-flex align-items-center" style="gap: 6px;">
                                                                        @if ($lesson->hls_status === 'ready')
                                                                            <span class="badge badge-success">OUT Adaptive HLS</span>
                                                                        @elseif (in_array($lesson->video_type, ['moodle', 'interactive', 'h5p', 'scorm'], true) || $filterCat === 'interactive')
                                                                            <span class="badge badge-primary">{{ strtoupper($lType) }}</span>
                                                                        @elseif ($lesson->lesson_type === 'rich_page')
                                                                            <span class="badge badge-secondary">Rich Lesson</span>
                                                                        @elseif ($lesson->is_live)
                                                                            <span class="badge badge-danger">Live Session</span>
                                                                        @elseif ($lesson->video_path)
                                                                            <span class="badge badge-info">Media Vault</span>
                                                                        @elseif ($lesson->getRawOriginal('video_url'))
                                                                            <span class="badge badge-secondary">Stream URL</span>
                                                                        @endif
                                                                        @if ($lesson->is_preview)
                                                                            <span class="badge badge-light border text-success">Free Preview</span>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                            @foreach ($topic->quizzes as $quiz)
                                                                <div class="out-curr-item d-flex align-items-center justify-content-between flex-wrap" data-curr-kind="quiz" data-curr-text="{{ strtolower($quiz->title) }}">
                                                                    <div>
                                                                        <i class="fa-solid fa-circle-question text-warning mr-2"></i>
                                                                        <strong>Quiz:</strong> {{ $quiz->title }}
                                                                        @if ($quiz->time_limit)
                                                                            <span class="text-muted small ml-2">({{ $quiz->time_limit }} min)</span>
                                                                        @endif
                                                                    </div>
                                                                    <span class="badge badge-warning text-dark">Pass {{ $quiz->passing_score ?? 70 }}% &middot; {{ $quiz->questions->count() }} Qs</span>
                                                                </div>
                                                            @endforeach
                                                            @foreach ($topic->assignments as $assignment)
                                                                <div class="out-curr-item d-flex align-items-center justify-content-between flex-wrap" data-curr-kind="assignment" data-curr-text="{{ strtolower($assignment->title) }}">
                                                                    <div>
                                                                        <i class="fa-solid fa-clipboard-check text-success mr-2"></i>
                                                                        <strong>Assignment:</strong> {{ $assignment->title }}
                                                                    </div>
                                                                    <span class="badge badge-light border">Max {{ $assignment->max_score ?? 100 }} pts</span>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="alert alert-info">
                                        <p class="mb-0">No curriculum available for this course yet.</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Instructor Tab -->
                        <div class="tab-pane fade" id="instructor" role="tabpanel">
                            <div class="mt-4">
                                <h5>Instructor Information</h5>
                                @if ($course->instructor)
                                    <div class="row">
                                        <div class="col-md-3">
                                            @if ($course->instructor->profile_photo)
                                                <img src="{{ asset('storage/' . $course->instructor->profile_photo) }}"
                                                    alt="{{ $course->instructor->name }}"
                                                    class="img-fluid rounded-circle w-75">
                                            @else
                                                <div class="bg-secondary rounded d-flex align-items-center justify-content-center"
                                                    style="height: 200px;">
                                                    <i class="fas fa-user fa-3x text-white"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="col-md-9">
                                            <h4>{{ $course->instructor->name }}</h4>
                                            @if ($course->instructor->specialization)
                                                <p class="text-muted">{{ $course->instructor->specialization }}</p>
                                            @endif
                                            @if ($course->instructor->bio)
                                                <p>{{ $course->instructor->bio }}</p>
                                            @endif
                                            <div class="mt-3">
                                                <p><strong>Email:</strong> {{ $course->instructor->email }}</p>
                                                @if ($course->instructor->phone)
                                                    <p><strong>Phone:</strong> {{ $course->instructor->phone }}</p>
                                                @endif
                                                @if ($course->instructor->years_experience)
                                                    <p><strong>Experience:</strong>
                                                        {{ $course->instructor->years_experience }} years</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="alert alert-info">
                                        <p>Instructor information not available.</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Reviews Tab -->
                        <div class="tab-pane fade" id="reviews" role="tabpanel">
                            <div class="mt-4">
                                <h5>Course Reviews</h5>
                                @if ($totalReviews > 0)
                                    <div class="mb-4">
                                        <div class="row">
                                            <div class="col-md-4 text-center">
                                                <h2 class="mb-0">{{ $averageRating }}</h2>
                                                <div class="text-warning mb-2">
                                                    @for ($i = 1; $i <= 5; $i++)
                                                        <i
                                                            class="fas fa-star{{ $i <= round($averageRating) ? '' : '-o' }}"></i>
                                                    @endfor
                                                </div>
                                                <p class="text-muted">{{ $totalReviews }} reviews</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="reviews-list">
                                        @foreach ($course->reviews as $review)
                                            <div class="card mb-3">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <h6 class="mb-1">
                                                                @if ($review->user->profile_photo)
                                                                    <img src="{{ asset('storage/' . $review->user->profile_photo) }}"
                                                                        alt="{{ $review->user->name }}"
                                                                        class="rounded-circle mr-2"
                                                                        style="width: 40px; height: 40px; object-fit: cover;">
                                                                @else
                                                                    <div class="bg-secondary rounded-circle d-inline-flex align-items-center justify-content-center mr-2"
                                                                        style="width: 40px; height: 40px;">
                                                                        <i class="fas fa-user text-white"></i>
                                                                    </div>
                                                                @endif
                                                                {{ $review->user->name }}
                                                            </h6>
                                                            <small
                                                                class="text-muted">{{ $review->created_at->format('M d, Y') }}</small>
                                                        </div>
                                                        <div class="text-warning">
                                                            @for ($i = 1; $i <= 5; $i++)
                                                                <i
                                                                    class="fas fa-star{{ $i <= $review->rating ? '' : '-o' }}"></i>
                                                            @endfor
                                                        </div>
                                                    </div>
                                                    @if ($review->comment)
                                                        <p class="mb-0">{{ $review->comment }}</p>
                                                    @endif

                                                    @if ($review->replies->count() > 0)
                                                        <div class="mt-3 pl-4 border-left border-primary">
                                                            <h6 class="mb-2">Instructor Replies:</h6>
                                                            @foreach ($review->replies as $reply)
                                                                <div class="mb-2">
                                                                    <strong>{{ $reply->user->name }}:</strong>
                                                                    <span
                                                                        class="text-muted ml-2">{{ $reply->reply }}</span>
                                                                    <small
                                                                        class="text-muted d-block">{{ $reply->created_at->format('M d, Y') }}</small>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="alert alert-info">
                                        <p>No reviews yet for this course.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function updateStatusColor(selectElement) {
                const $select = $(selectElement);
                const status = $select.val();

                $select.removeClass('bg-success bg-warning bg-secondary bg-dark text-white text-dark');

                switch (status) {
                    case 'published':
                        $select.addClass('bg-success text-white');
                        break;
                    case 'pending':
                        $select.addClass('bg-warning text-dark');
                        break;
                    case 'draft':
                        $select.addClass('bg-secondary text-white');
                        break;
                    case 'archived':
                        $select.addClass('bg-dark text-white');
                        break;
                }
            }

            $(document).ready(function() {
                $('.status-select').each(function() {
                    updateStatusColor(this);
                });

                // Curriculum Search & Type Filter on Admin Course Details
                let activeCurrFilter = 'all';
                function applyCurriculumFilter() {
                    const q = ($('#adminCurriculumSearch').val() || '').trim().toLowerCase();
                    $('.out-curr-topic').each(function () {
                        const $topic = $(this);
                        let visibleCount = 0;
                        $topic.find('.out-curr-item').each(function () {
                            const $item = $(this);
                            const kind = $item.data('curr-kind');
                            const text = String($item.data('curr-text') || '');
                            const matchesKind = (activeCurrFilter === 'all' || kind === activeCurrFilter);
                            const matchesText = (!q || text.includes(q));
                            if (matchesKind && matchesText) {
                                $item.removeClass('d-none').addClass('d-flex');
                                visibleCount++;
                            } else {
                                $item.addClass('d-none').removeClass('d-flex');
                            }
                        });
                        if (q || activeCurrFilter !== 'all') {
                            $topic.toggle(visibleCount > 0);
                            if (visibleCount > 0) $topic.find('.out-curr-collapse').addClass('show');
                        } else {
                            $topic.show();
                        }
                    });
                }
                $('#adminCurriculumSearch').on('input', applyCurriculumFilter);
                $('.out-curr-filter-btn').on('click', function () {
                    $('.out-curr-filter-btn').removeClass('active');
                    $(this).addClass('active');
                    activeCurrFilter = $(this).data('curr-filter') || 'all';
                    applyCurriculumFilter();
                });
                let allExpanded = false;
                $('#btnToggleAllCurr').on('click', function () {
                    allExpanded = !allExpanded;
                    $('.out-curr-collapse').toggleClass('show', allExpanded);
                    $(this).html(allExpanded
                        ? '<i class="fa-solid fa-down-left-and-up-right-to-center mr-1"></i>Collapse All'
                        : '<i class="fa-solid fa-up-right-and-down-left-from-center mr-1"></i>Expand All');
                });

                $(document).on('click', '.approve-course-btn', function() {
                    const courseId = $(this).data('course-id');
                    const courseTitle = $(this).data('course-title');

                    Swal.fire({
                        title: 'Approve Course',
                        html: `
                <p>Are you sure you want to approve this course?</p>
                <p><strong>${courseTitle}</strong></p>
                <textarea id="approve-reason" class="swal2-textarea" placeholder="Enter approval reason (optional)" style="width: -webkit-fill-available; min-height: 100px; margin-top: 10px;"></textarea>
            `,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-check"></i> Approve',
                        cancelButtonText: '<i class="fas fa-times"></i> Cancel',
                        preConfirm: () => {
                            return {
                                reason: document.getElementById('approve-reason').value
                            };
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const reason = result.value.reason;

                            const form = $('<form>', {
                                'method': 'POST',
                                'action': '{{ route('admin.courses.approve', ':id') }}'
                                    .replace(':id', courseId)
                            });

                            form.append($('<input>', {
                                'type': 'hidden',
                                'name': '_token',
                                'value': '{{ csrf_token() }}'
                            }));

                            if (reason) {
                                form.append($('<input>', {
                                    'type': 'hidden',
                                    'name': 'reason',
                                    'value': reason
                                }));
                            }

                            $('body').append(form);
                            form.submit();
                        }
                    });
                });

                $(document).on('click', '.reject-course-btn', function() {
                    const courseId = $(this).data('course-id');
                    const courseTitle = $(this).data('course-title');

                    Swal.fire({
                        title: 'Reject Course',
                        html: `
                <p>Are you sure you want to reject this course?</p>
                <p><strong>${courseTitle}</strong></p>
                <textarea id="reject-reason" class="swal2-textarea" placeholder="Enter rejection reason (optional)" style="width: -webkit-fill-available; min-height: 100px; margin-top: 10px;"></textarea>
            `,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#ffc107',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-times"></i> Reject',
                        cancelButtonText: '<i class="fas fa-arrow-left"></i> Cancel',
                        preConfirm: () => {
                            return {
                                reason: document.getElementById('reject-reason').value
                            };
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const reason = result.value.reason;

                            const form = $('<form>', {
                                'method': 'POST',
                                'action': '{{ route('admin.courses.reject', ':id') }}'.replace(
                                    ':id', courseId)
                            });

                            form.append($('<input>', {
                                'type': 'hidden',
                                'name': '_token',
                                'value': '{{ csrf_token() }}'
                            }));

                            if (reason) {
                                form.append($('<input>', {
                                    'type': 'hidden',
                                    'name': 'reason',
                                    'value': reason
                                }));
                            }

                            $('body').append(form);
                            form.submit();
                        }
                    });
                });
            });
        </script>
    @endpush
@endsection
