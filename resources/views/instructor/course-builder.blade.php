@extends(!empty($isAdminBuilder) ? 'layouts.admin' : 'layouts.instructor')

@if(!empty($isAdminBuilder))
@section('title', isset($course) ? 'Edit Course' : 'Create Course')
@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.courses.index') }}">Courses</a></div>
        <div class="breadcrumb-item">{{ isset($course) ? 'Edit Course' : 'Create Course' }}</div>
    </div>
@endsection
@endif

@section(!empty($isAdminBuilder) ? 'main-content' : 'content')
    <section class="section-bg fix">
        <div class="container">
            <div class="course-builder-layout">
                <div class="course-builder-main">
                    <!-- Course Builder Header -->
                    <div class="course-builder-header">
                        <div class="builder-title">
                            <i class="fa-solid fa-arrow-left" onclick="window.history.back()"
                                style="cursor: pointer; margin-right: 15px;"></i>
                            <h2>
                                @isset($course)
                                    Edit Course
                                @else
                                    Course Builder
                                @endisset
                            </h2>
                        </div>
                        <div class="builder-progress">
                            <div class="progress-step active" data-step="1">
                                <span class="step-number">1</span>
                                <span class="step-label">Basics</span>
                            </div>
                            <div class="progress-step" data-step="2">
                                <span class="step-number">2</span>
                                <span class="step-label">Curriculum</span>
                            </div>
                            <div class="progress-step" data-step="3">
                                <span class="step-number">3</span>
                                <span class="step-label">Additional</span>
                            </div>
                        </div>
                        <div class="builder-actions d-flex flex-wrap gap-2 align-items-center">
                            @isset($course)
                                @php
                                    $syncState = $course->engine_sync_status ?? ($course->moodle_course_id ? 'synced' : 'queued');
                                    $syncBadgeClass = $syncState === 'synced'
                                        ? 'badge-success bg-success text-white'
                                        : (in_array($syncState, ['error', 'failed'], true)
                                            ? 'badge-danger bg-danger text-white'
                                            : 'badge-info bg-info text-dark');
                                    $syncIcon = $syncState === 'synced'
                                        ? 'fa-circle-check'
                                        : (in_array($syncState, ['error', 'failed'], true) ? 'fa-triangle-exclamation' : 'fa-rotate');
                                    $syncLabel = $syncState === 'synced'
                                        ? 'Synced with Sovereign Engine ✓'
                                        : (in_array($syncState, ['error', 'failed'], true) ? 'Sovereign Engine Sync Needs Attention' : 'Sovereign Engine Queued');
                                    $syncTitle = $course->engine_synced_at
                                        ? ('Last synced ' . $course->engine_synced_at->diffForHumans())
                                        : 'Silent background synchronization status';
                                @endphp
                                <span id="sovereignSyncBadge" class="badge {{ $syncBadgeClass }} px-2 py-1" style="font-size: 0.72rem;" title="{{ $syncTitle }}">
                                    <i class="fa-solid {{ $syncIcon }} me-1"></i>
                                    {{ $syncLabel }}
                                </span>
                            @endisset
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="focusUnifiedAiBuilder()">
                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i>AI Course Builder
                            </button>
                            <button type="button" class="btn-publish" id="publishBtn" style="display: none;">
                                <i class="fa-solid fa-rocket"></i>
                                Publish
                            </button>
                        </div>
                    </div>

                    @php
                        $formAction = !empty($isAdminBuilder)
                            ? (isset($course) ? route('admin.courses.update', $course->id) : route('admin.courses.store'))
                            : (isset($course) ? route('instructor.courses.update', $course->id) : route('instructor.courses.store'));
                    @endphp
                    <form id="courseBuilderForm" class="course-builder-form" method="POST"
                        action="{{ $formAction }}"
                        enctype="multipart/form-data">
                        @csrf
                        @isset($course)
                            @method('PUT')
                        @endisset

                        <!-- Step 1: Basics -->
                        <div class="builder-step active" data-step="1">
                            <!-- Unified Stage 1 AI Course Builder Card -->
                            <style>
                                #unifiedAiCourseBuilderCard {
                                    border-radius: 12px;
                                    border: 1px solid #d5e3f8;
                                    background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
                                    box-shadow: 0 2px 10px rgba(1, 59, 166, 0.05);
                                }
                                #unifiedAiCourseBuilderCard .ai-card-header {
                                    display: flex;
                                    align-items: center;
                                    justify-content: space-between;
                                    gap: 12px;
                                    padding: 12px 16px;
                                    border-bottom: 1px solid #e6eef9;
                                    background: transparent;
                                }
                                #unifiedAiCourseBuilderCard .ai-brand-pill {
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 6px;
                                    padding: 4px 10px;
                                    border-radius: 999px;
                                    background: #013ba6;
                                    color: #ffffff;
                                    font-size: 11px;
                                    font-weight: 700;
                                    letter-spacing: 0.02em;
                                    white-space: nowrap;
                                }
                                #unifiedAiCourseBuilderCard .ai-field-label {
                                    display: block;
                                    font-size: 12px;
                                    font-weight: 600;
                                    color: #1e293b;
                                    margin-bottom: 4px;
                                }
                                #unifiedAiCourseBuilderCard .form-control,
                                #unifiedAiCourseBuilderCard .form-select {
                                    height: 36px;
                                    font-size: 13px;
                                    border-color: #cbd5e1;
                                    border-radius: 8px;
                                    background-color: #ffffff;
                                }
                                #unifiedAiCourseBuilderCard textarea.form-control {
                                    height: auto;
                                    min-height: 78px;
                                    line-height: 1.45;
                                    padding: 8px 12px;
                                }
                                #unifiedAiCourseBuilderCard input[type="file"].form-control {
                                    padding: 5px 10px;
                                    line-height: 1.5;
                                }
                                #unifiedAiCourseBuilderCard .ai-pills-wrap {
                                    display: flex;
                                    flex-wrap: wrap;
                                    gap: 8px;
                                    margin-top: 8px;
                                }
                                #unifiedAiCourseBuilderCard .ai-prompt-pill {
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 6px;
                                    padding: 5px 12px;
                                    border-radius: 999px;
                                    border: 1px solid #bfdbfe;
                                    background: #ffffff;
                                    color: #013ba6;
                                    font-size: 12px;
                                    font-weight: 600;
                                    line-height: 1.25;
                                    cursor: pointer;
                                    transition: all 0.15s ease;
                                }
                                #unifiedAiCourseBuilderCard .ai-prompt-pill:hover {
                                    background: #eff6ff;
                                    border-color: #013ba6;
                                }
                                #unifiedAiCourseBuilderCard .ai-action-bar {
                                    display: flex;
                                    flex-wrap: wrap;
                                    align-items: center;
                                    justify-content: space-between;
                                    gap: 10px;
                                    padding-top: 12px;
                                    margin-top: 10px;
                                    border-top: 1px solid #e6eef9;
                                }
                                #unifiedAiCourseBuilderCard .ai-action-group {
                                    display: flex;
                                    flex-wrap: wrap;
                                    align-items: center;
                                    gap: 8px;
                                }
                                #unifiedAiCourseBuilderCard .ai-action-bar .btn {
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 6px;
                                    font-size: 12.5px;
                                    font-weight: 600;
                                    padding: 6px 12px;
                                    border-radius: 8px;
                                    white-space: nowrap;
                                }
                            </style>
                            <div class="card mb-4" id="unifiedAiCourseBuilderCard">
                                <div class="ai-card-header">
                                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                        <span class="ai-brand-pill"><i class="fa-solid fa-wand-magic-sparkles"></i> Wolinet AI</span>
                                        <h5 class="mb-0" style="font-size:15px;font-weight:700;color:#0f172a;">AI Course Builder (One-Prompt Full Course Draft)</h5>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-light border" style="font-size:12px;padding:4px 10px;border-radius:8px;white-space:nowrap;" onclick="document.getElementById('unifiedAiBuilderBody').classList.toggle('d-none')">
                                        <i class="fa-solid fa-chevron-up"></i> Toggle
                                    </button>
                                </div>
                                <div class="card-body" style="padding: 16px;" id="unifiedAiBuilderBody">
                                    <div style="margin-bottom: 12px;">
                                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:4px;">
                                            <label class="ai-field-label mb-0" for="aiCoursePrompt">Course Prompt</label>
                                            <span style="font-size:11.5px;color:#64748b;" id="aiPromptSuggestStatus">Enter a course title below for tailored prompt pills</span>
                                        </div>
                                        <textarea id="aiCoursePrompt" class="form-control" rows="3" oninput="lastAiCourseDraft = null;" placeholder="Describe the course topic, audience, modules, labs, quizzes, and capstone..."></textarea>
                                        <div id="aiPromptPills" class="ai-pills-wrap"></div>
                                    </div>

                                    <div class="row" style="row-gap: 10px; margin-bottom: 10px;">
                                        <div class="col-md-4 col-12">
                                            <label class="ai-field-label" for="aiCourseCategoryId">Category</label>
                                            <select id="aiCourseCategoryId" class="form-control">
                                                <option value="">Auto-select Category</option>
                                                @foreach ($categoryOptions as $option)
                                                    <option value="{{ $option->id }}" {{ (string) $selectedCategoryId === (string) $option->id ? 'selected' : '' }}>
                                                        {{ $option->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 col-12">
                                            <label class="ai-field-label" for="aiCourseSubcategoryId">Subcategory</label>
                                            <select id="aiCourseSubcategoryId" class="form-control">
                                                <option value="">Optional Subcategory</option>
                                                @foreach ($subcategoryOptions ?? [] as $subOpt)
                                                    <option value="{{ $subOpt->id }}" data-parent-id="{{ $subOpt->parent_id }}" {{ (string) ($selectedSubcategoryId ?? '') === (string) $subOpt->id ? 'selected' : '' }}>
                                                        {{ $subOpt->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 col-12">
                                            <label class="ai-field-label" for="aiCourseLanguageId">Language</label>
                                            <select id="aiCourseLanguageId" class="form-control">
                                                <option value="">Default Language</option>
                                                @foreach ($languageOptions as $option)
                                                    <option value="{{ $option->id }}" {{ (string) $selectedLanguageId === (string) $option->id ? 'selected' : '' }}>
                                                        {{ $option->name }}@if ($option->native_name) ({{ $option->native_name }})@endif
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row" style="row-gap: 10px; margin-bottom: 10px;">
                                        <div class="col-md-6 col-12">
                                            <label class="ai-field-label" for="aiCourseDoc">Reference Document <span style="font-weight:400;color:#64748b;">(.txt, .md, .csv, .pdf)</span></label>
                                            <input type="file" id="aiCourseDoc" class="form-control" accept=".txt,.md,.csv,.html,.json,.pdf">
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <label class="ai-field-label" for="aiCourseRefUrl">Reference URL <span style="font-weight:400;color:#64748b;">(Syllabus or Web Doc)</span></label>
                                            <input type="url" id="aiCourseRefUrl" class="form-control" placeholder="https://example.org/syllabus">
                                        </div>
                                    </div>

                                    <div class="row" style="row-gap: 10px; margin-bottom: 10px;">
                                        <div class="col-md-3 col-6">
                                            <label class="ai-field-label" for="aiCourseDeliveryMode">Delivery Mode</label>
                                            <select id="aiCourseDeliveryMode" class="form-control">
                                                <option value="online" selected>Online</option>
                                                <option value="face_to_face">Face-to-Face</option>
                                                <option value="hybrid">Hybrid</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="ai-field-label" for="aiCoursePricingModel">Pricing</label>
                                            <select id="aiCoursePricingModel" class="form-control" onchange="document.getElementById('aiCoursePrice').disabled = (this.value !== 'paid');">
                                                <option value="free" selected>Free</option>
                                                <option value="paid">Paid</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="ai-field-label" for="aiCoursePrice">Price ({{ base_currency_code() }})</label>
                                            <input type="number" id="aiCoursePrice" class="form-control" value="0" min="0" disabled>
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="ai-field-label" for="aiCourseStatus">Save Status</label>
                                            <select id="aiCourseStatus" class="form-control">
                                                <option value="draft" selected>Save as Draft</option>
                                                <option value="published">{{ !empty($isAdminBuilder) ? 'Publish Immediately' : 'Submit for Approval' }}</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div style="padding: 4px 0 2px;">
                                        <label for="aiCourseGenerateCover" style="display:inline-flex;align-items:center;gap:8px;margin:0;cursor:pointer;font-size:12.5px;color:#334155;">
                                            <input type="checkbox" id="aiCourseGenerateCover" checked style="width:15px;height:15px;margin:0;cursor:pointer;">
                                            <span>Auto-generate AI course cover thumbnail</span>
                                        </label>
                                    </div>

                                    <div class="ai-action-bar">
                                        <div class="ai-action-group">
                                            <button type="button" class="btn btn-outline-primary" onclick="runAiCourseBuilder()">
                                                <i class="fa-solid fa-sparkles"></i> Generate Preview
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" id="applyAiCourseBtn" disabled onclick="applyAiCourseDraft()">
                                                <i class="fa-solid fa-check"></i> Apply Draft to Builder
                                            </button>
                                        </div>
                                        <button type="button" class="btn btn-success" id="createFullAiCourseBtn" onclick="createFullAiCourse()">
                                            <i class="fa-solid fa-wand-magic-sparkles"></i> Generate Full Course
                                        </button>
                                    </div>
                                    <div id="aiCoursePreview" class="mt-2"></div>
                                </div>
                            </div>

                            <div class="step-content">
                                <div class="step-left">
                                    <!-- Title -->
                                    <div class="form-group">
                                        <label>
                                            Title
                                            <i class="fa-solid fa-sparkles" style="color: #228ddd; margin-left: 5px;"></i>
                                        </label>
                                        <input type="text" name="title" id="course-title" class="form-control"
                                            placeholder="Enter course title (AI auto-suggests full course prompts above)"
                                            value="@isset($course){{ old('title', $course->title) }}@else{{ old('title') }}@endisset"
                                            required>
                                    </div>

                                    <!-- Description -->
                                    <div class="form-group">
                                        <label>
                                            Description
                                            <i class="fa-solid fa-sparkles" style="color: #228ddd; margin-left: 5px;"></i>
                                            <button type="button" class="btn btn-sm btn-outline-primary ml-2"
                                                id="generateDescriptionBtn" style="font-size: 0.7rem; padding: 2px 8px;">
                                                <i class="fa-solid fa-wand-magic-sparkles"></i> Generate with AI
                                            </button>
                                        </label>
                                        <div class="rich-editor-toolbar">
                                            <div class="toolbar-group">
                                                <select class="format-select">
                                                    <option value="Paragraph">Paragraph</option>
                                                    <option value="Heading 1">Heading 1</option>
                                                    <option value="Heading 2">Heading 2</option>
                                                    <option value="Heading 3">Heading 3</option>
                                                </select>
                                                <button type="button" class="toolbar-btn" data-command="bold"
                                                    title="Bold"><i class="fa-solid fa-bold"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="italic"
                                                    title="Italic"><i class="fa-solid fa-italic"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="underline"
                                                    title="Underline"><i class="fa-solid fa-underline"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="link"
                                                    title="Link"><i class="fa-solid fa-link"></i></button>
                                            </div>
                                            <div class="toolbar-group">
                                                <button type="button" class="toolbar-btn" data-command="align" data-value=""
                                                    title="Align Left"><i class="fa-solid fa-align-left"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="align"
                                                    data-value="center" title="Align Center"><i
                                                        class="fa-solid fa-align-center"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="align"
                                                    data-value="right" title="Align Right"><i
                                                        class="fa-solid fa-align-right"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="align"
                                                    data-value="justify" title="Justify"><i
                                                        class="fa-solid fa-align-justify"></i></button>
                                            </div>
                                            <div class="toolbar-group">
                                                <button type="button" class="toolbar-btn" data-command="list"
                                                    data-value="bullet" title="Bullet List"><i
                                                        class="fa-solid fa-list-ul"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="list"
                                                    data-value="ordered" title="Numbered List"><i
                                                        class="fa-solid fa-list-ol"></i></button>
                                                <button type="button" class="toolbar-btn" onclick="insertHtmlTablePrompt(window.quillEditor)"
                                                    title="Insert Comparison Table"><i class="fa-solid fa-table"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="code-block"
                                                    title="Code Block"><i class="fa-solid fa-code"></i></button>
                                                <button type="button" class="toolbar-btn" onclick="triggerEditorVaultUpload(window.quillEditor)"
                                                    title="Upload Media/Image to Sovereign Vault"><i class="fa-solid fa-cloud-arrow-up"></i></button>
                                            </div>
                                        </div>
                                        <div class="rich-editor-wrapper">
                                            <div class="rich-editor"></div>
                                            <textarea name="description" class="rich-editor-textarea"
                                                style="display: none;"></textarea>
                                        </div>

                                    </div>

                                    <!-- Options Tabs -->
                                    <div class="options-tabs">
                                        <div class="tab-header">
                                            <button type="button" class="tab-btn active" data-tab="general">
                                                <i class="fa-solid fa-gear"></i>
                                                General
                                            </button>
                                        </div>
                                        <div class="tab-content">
                                            <div class="tab-pane active" id="general-tab">
                                                <div class="form-row">
                                                    <div class="form-group">
                                                        <label>Maximum Student</label>
                                                        <input type="number" name="max_students" id="max_students"
                                                            class="form-control"
                                                            value="@isset($course){{ old('max_students', $course->max_students) }}@else{{ old('max_students', '20') }}@endisset"
                                                            min="1">
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Difficulty Level</label>
                                                        <select name="difficulty" class="form-control">
                                                            <option value="beginner"
                                                                @isset($course){{ old('difficulty', $course->difficulty) === 'beginner' ? 'selected' : '' }}@else{{ old('difficulty') === 'beginner' ? 'selected' : '' }}@endisset>
                                                                Beginner</option>
                                                            <option value="intermediate"
                                                                @isset($course){{ old('difficulty', $course->difficulty) === 'intermediate' ? 'selected' : '' }}@else{{ old('difficulty') === 'intermediate' ? 'selected' : '' }}@endisset>
                                                                Intermediate</option>
                                                            <option value="advanced"
                                                                @isset($course){{ old('difficulty', $course->difficulty) === 'advanced' ? 'selected' : '' }}@else{{ old('difficulty') === 'advanced' ? 'selected' : '' }}@endisset>
                                                                Advanced</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="form-group">
                                                    <label class="custom-control custom-control--checkbox">
                                                        <input type="checkbox" name="public_course" id="public_course"
                                                            @isset($course){{ old('public_course', $course->public_course) ? 'checked' : '' }}@else{{ old('public_course') ? 'checked' : '' }}@endisset>
                                                        <span class="control-indicator"></span>
                                                        <span class="control-label">Public Course</span>
                                                    </label>
                                                </div>
                                                <div class="card border mb-3" style="border-radius: 10px; background: #fafcff;">
                                                    <div class="card-body p-3">
                                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">
                                                            <label class="custom-control custom-control--checkbox mb-0">
                                                                <input type="checkbox" name="is_live_course" id="is_live_course"
                                                                    @isset($course){{ old('is_live_course', $course->is_live_course) ? 'checked' : '' }}@else{{ old('is_live_course') ? 'checked' : '' }}@endisset>
                                                                <span class="control-indicator"></span>
                                                                <span class="control-label">
                                                                    Live Course
                                                                    <span class="badge bg-danger text-white ms-2" style="font-size:0.65rem;letter-spacing:0.5px;">LIVE</span>
                                                                </span>
                                                            </label>
                                                            <small class="text-muted">Show a Live badge on course cards in the frontend and app.</small>
                                                        </div>

                                                        @php
                                                            $dMode = old('delivery_mode', $course->delivery_mode ?? 'online');
                                                            $isCampusMode = in_array($dMode, ['face_to_face', 'hybrid'], true);
                                                            $cType = old('course_type', $course->course_type ?? 'course');
                                                        @endphp
                                                        <input type="hidden" name="drip_enabled" value="0">
                                                        <div class="row g-2">
                                                            <div class="col-md-5 mb-2">
                                                                <label class="small font-weight-bold text-dark mb-1">How Students Attend</label>
                                                                <select name="delivery_mode" id="delivery_mode" class="form-control form-control-sm">
                                                                    <option value="online" {{ $dMode === 'online' ? 'selected' : '' }}>Online — Learn Anytime</option>
                                                                    <option value="face_to_face" {{ $dMode === 'face_to_face' ? 'selected' : '' }}>In-Person — On Campus</option>
                                                                    <option value="hybrid" {{ $dMode === 'hybrid' ? 'selected' : '' }}>Hybrid — Campus + Online</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-4 mb-2">
                                                                <label class="small font-weight-bold text-dark mb-1">Course Format</label>
                                                                <select name="course_type" class="form-control form-control-sm">
                                                                    <option value="course" {{ $cType === 'course' ? 'selected' : '' }}>Full Course</option>
                                                                    <option value="quiz" {{ $cType === 'quiz' ? 'selected' : '' }}>Single Quiz</option>
                                                                    <option value="test_series" {{ $cType === 'test_series' ? 'selected' : '' }}>Practice Exam Series</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-3 mb-2">
                                                                <label class="small font-weight-bold text-dark mb-1">Course Duration</label>
                                                                <input type="text" name="duration_label" class="form-control form-control-sm" placeholder="e.g. 4 Weeks"
                                                                    value="{{ old('duration_label', $course->duration_label ?? '') }}">
                                                            </div>
                                                        </div>

                                                        <div id="campusDeliveryFields" class="p-3 rounded border mt-2" style="background:#ffffff; display: {{ $isCampusMode ? 'block' : 'none' }};">
                                                            <h6 class="text-primary font-weight-bold small mb-3"><i class="fa-solid fa-building-columns me-1"></i> Campus &amp; Classroom Details</h6>
                                                            <div class="row g-2">
                                                                <div class="col-md-6 mb-2">
                                                                    <label class="small font-weight-bold mb-1">Campus / Regional Center</label>
                                                                    <select name="default_branch_id" id="default_branch_id" class="form-control form-control-sm lms-searchable-select" data-search-placeholder="Search campus...">
                                                                        <option value="">-- Any Campus --</option>
                                                                        @foreach($campusBranches ?? [] as $cb)
                                                                            <option value="{{ $cb->id }}" {{ (string) old('default_branch_id', $course->default_branch_id ?? '') === (string) $cb->id ? 'selected' : '' }}>{{ $cb->name }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-6 mb-2">
                                                                    <label class="small font-weight-bold mb-1">Classroom / Venue</label>
                                                                    <select name="default_venue_id" id="default_venue_id" class="form-control form-control-sm lms-searchable-select" data-search-placeholder="Search venue...">
                                                                        <option value="">-- Any Classroom --</option>
                                                                        @foreach($campusVenues ?? [] as $cv)
                                                                            <option value="{{ $cv->id }}" data-branch-id="{{ $cv->branch_id }}" {{ (string) old('default_venue_id', $course->default_venue_id ?? '') === (string) $cv->id ? 'selected' : '' }}>{{ $cv->name }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="row g-2 align-items-end mt-1">
                                                                <div class="col-md-4 mb-2">
                                                                    <label class="small font-weight-bold mb-1">Minimum Attendance Required</label>
                                                                    <div class="input-group input-group-sm">
                                                                        <input type="number" name="attendance_threshold" class="form-control" min="0" max="100"
                                                                            value="{{ old('attendance_threshold', $course->attendance_threshold ?? 75) }}">
                                                                        <span class="input-group-text">%</span>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4 mb-2">
                                                                    <label class="small font-weight-bold d-block mb-1">Staff / OUT Member Discount</label>
                                                                    <label class="custom-control custom-control--checkbox mb-0">
                                                                        <input type="checkbox" name="has_discount" value="1"
                                                                            {{ old('has_discount', $course->has_discount ?? false) ? 'checked' : '' }}>
                                                                        <span class="control-indicator"></span>
                                                                        <span class="control-label small">Enable Discount</span>
                                                                    </label>
                                                                </div>
                                                                <div class="col-md-4 mb-2">
                                                                    <label class="small font-weight-bold mb-1">Discount Amount</label>
                                                                    <div class="input-group input-group-sm">
                                                                        <span class="input-group-text">{{ base_currency_code() }}</span>
                                                                        <input type="number" step="0.01" min="0" name="discount_amount" class="form-control"
                                                                            value="{{ old('discount_amount', $course->discount_amount ?? 0) }}">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="row g-2 mt-2 pt-2 border-top">
                                                                <div class="col-md-6">
                                                                    <label class="custom-control custom-control--checkbox mb-0">
                                                                        <input type="checkbox" name="allow_online_f2f_payment" value="1"
                                                                            {{ old('allow_online_f2f_payment', $course->allow_online_f2f_payment ?? true) ? 'checked' : '' }}>
                                                                        <span class="control-indicator"></span>
                                                                        <span class="control-label small">Accept Online &amp; Bank Payments</span>
                                                                    </label>
                                                                </div>
                                                                @if(!empty($isAdminBuilder))
                                                                    <div class="col-md-6">
                                                                        <label class="custom-control custom-control--checkbox mb-0">
                                                                            <input type="checkbox" name="f2f_commission_enabled" value="1"
                                                                                {{ old('f2f_commission_enabled', $course->f2f_commission_enabled ?? false) ? 'checked' : '' }}>
                                                                            <span class="control-indicator"></span>
                                                                            <span class="control-label small">Share Revenue with Instructor (off = 100% OUT)</span>
                                                                        </label>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="card border mb-0" style="border-radius: 10px; background: #fafcff;">
                                                    <div class="card-body p-3">
                                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                                            <strong class="small text-dark"><i class="fa-solid fa-chalkboard-user me-1 text-primary"></i>Teaching Team &amp; Co-instructors</strong>
                                                            <span class="badge bg-light text-secondary border" style="font-size:0.7rem;">Searchable Roster</span>
                                                        </div>
                                                        <div class="row g-2">
                                                            @if(!empty($isAdminBuilder))
                                                                <div class="col-md-6 mb-2">
                                                                    <label class="small font-weight-bold mb-1">Assign Instructor</label>
                                                                    <select name="instructor_id" class="form-control form-control-sm lms-searchable-select" data-search-placeholder="Search primary instructor by name or email..." data-max-visible="6">
                                                                        @foreach($instructorsList as $inst)
                                                                            <option value="{{ $inst->id }}" {{ (int) old('instructor_id', $course->instructor_id ?? auth()->id()) === (int) $inst->id ? 'selected' : '' }}>
                                                                                {{ $inst->name }} ({{ $inst->email }})
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                            @endif
                                                            <div class="{{ !empty($isAdminBuilder) ? 'col-md-6' : 'col-12' }} mb-2">
                                                                <label class="small font-weight-bold mb-1">Assistant Instructor</label>
                                                                <select name="assistant_instructor_id" class="form-control form-control-sm lms-searchable-select" data-search-placeholder="Search assistant instructor..." data-max-visible="6" {{ empty($canManagePricingAndTeam) ? 'disabled' : '' }}>
                                                                    <option value="">-- No Assistant Assigned --</option>
                                                                    @foreach($instructorsList as $inst)
                                                                        <option value="{{ $inst->id }}" {{ (int) old('assistant_instructor_id', $course->assistant_instructor_id ?? 0) === (int) $inst->id ? 'selected' : '' }}>
                                                                            {{ $inst->name }} ({{ $inst->email }})
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <div class="mt-2 p-2 border rounded bg-white">
                                                            <input type="hidden" name="co_instructors_present" value="1">
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <strong class="small"><i class="fa-solid fa-user-group me-1 text-primary"></i>Co-instructors</strong>
                                                                @if(!empty($canManagePricingAndTeam))
                                                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="addCoInstructorRow()">
                                                                        <i class="fa-solid fa-plus me-1"></i>Add Co-instructor
                                                                    </button>
                                                                @endif
                                                            </div>
                                                            <p class="text-muted mb-2" style="font-size:0.74rem;line-height:1.4;">
                                                                Primary keeps 100% of the instructor share. Co-instructors appear on the course page and receive their revenue share per sale. With &ldquo;Can edit&rdquo; they can manage curriculum, quizzes, assignments, FAQs, and live classes (never pricing, team, or deletion).
                                                            </p>
                                                            <div id="coInstructorsList">
                                                                @php
                                                                    $existingCos = old('co_instructors', $courseDataArray['co_instructors'] ?? []);
                                                                    $approvedCoOptions = $instructorsList->filter(fn ($u) => ($u->role ?? 'instructor') === 'instructor');
                                                                @endphp
                                                                @foreach($existingCos as $idx => $co)
                                                                    @php $coEmail = $co['email'] ?? ''; @endphp
                                                                    <div class="row g-2 align-items-center mb-2 co-instructor-row">
                                                                        <div class="col-md-5">
                                                                            @if(!empty($canManagePricingAndTeam))
                                                                                <select name="co_instructors[{{ $idx }}][email]" class="form-control form-control-sm lms-searchable-select" data-search-placeholder="Search approved instructor..." data-max-visible="6">
                                                                                    <option value="">-- Select Instructor --</option>
                                                                                    @foreach($approvedCoOptions as $inst)
                                                                                        <option value="{{ $inst->email }}" {{ strtolower($coEmail) === strtolower($inst->email) ? 'selected' : '' }}>
                                                                                            {{ $inst->name }} ({{ $inst->email }})
                                                                                        </option>
                                                                                    @endforeach
                                                                                    @if($coEmail && !$approvedCoOptions->contains(fn ($u) => strtolower($u->email) === strtolower($coEmail)))
                                                                                        <option value="{{ $coEmail }}" selected>{{ $coEmail }}</option>
                                                                                    @endif
                                                                                </select>
                                                                            @else
                                                                                <input type="email" name="co_instructors[{{ $idx }}][email]" class="form-control form-control-sm" value="{{ $coEmail }}" readonly>
                                                                            @endif
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <div class="input-group input-group-sm">
                                                                                <input type="number" name="co_instructors[{{ $idx }}][revenue_share]" class="form-control" min="0" max="100" step="0.5" value="{{ $co['revenue_share'] ?? 0 }}" {{ empty($canManagePricingAndTeam) ? 'readonly' : '' }}>
                                                                                <span class="input-group-text">%</span>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <label class="form-check-label small d-flex align-items-center gap-1 mb-0">
                                                                                <input type="checkbox" name="co_instructors[{{ $idx }}][can_edit]" value="1" class="form-check-input mt-0" {{ !empty($co['can_edit']) ? 'checked' : '' }} {{ empty($canManagePricingAndTeam) ? 'disabled' : '' }}>
                                                                                Can edit
                                                                            </label>
                                                                        </div>
                                                                        @if(!empty($canManagePricingAndTeam))
                                                                            <div class="col-md-1 text-end">
                                                                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.co-instructor-row').remove()" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                            <small class="text-muted d-block" style="font-size:0.72rem;">Requires an approved instructor account. Revenue share is the % of instructor earnings from each sale.</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="step-right">
                                    <!-- Visibility -->
                                    <div class="form-group">
                                        <label>Visibility</label>
                                        <select name="visibility" class="form-control">
                                            <option value="public"
                                                @isset($course){{ old('visibility', $course->visibility) === 'public' ? 'selected' : '' }}@else{{ old('visibility') === 'public' ? 'selected' : '' }}@endisset>
                                                <i class="fa-solid fa-eye"></i> Public
                                            </option>
                                            <option value="private"
                                                @isset($course){{ old('visibility', $course->visibility) === 'private' ? 'selected' : '' }}@else{{ old('visibility') === 'private' ? 'selected' : '' }}@endisset>
                                                Private</option>
                                            <option value="draft"
                                                @isset($course){{ old('visibility', $course->visibility) === 'draft' ? 'selected' : '' }}@else{{ old('visibility') === 'draft' ? 'selected' : '' }}@endisset>
                                                Draft</option>
                                        </select>
                                    </div>

                                    <!-- Schedule -->
                                    <div class="form-group">
                                        <label class="custom-control custom-control--checkbox">
                                            <input type="checkbox" name="schedule_enabled" id="schedule_enabled"
                                                @isset($course){{ old('schedule_enabled', $course->schedule_enabled) ? 'checked' : '' }}@else{{ old('schedule_enabled') ? 'checked' : '' }}@endisset>
                                            <span class="control-indicator"></span>
                                            <span class="control-label">Schedule</span>
                                        </label>
                                        @php
                                            $scheduleDisplayStyle = 'none';
                                            $scheduleDateValue = old('schedule_date', '');
                                            if (isset($course)) {
                                                $scheduleEnabled = old('schedule_enabled', $course->schedule_enabled);
                                                $scheduleDisplayStyle = $scheduleEnabled ? 'block' : 'none';
                                                if ($course->schedule_date) {
                                                    $scheduleDateValue = old(
                                                        'schedule_date',
                                                        $course->schedule_date->format('Y-m-d\TH:i'),
                                                    );
                                                }
                                            } else {
                                                $scheduleEnabled = old('schedule_enabled', false);
                                                $scheduleDisplayStyle = $scheduleEnabled ? 'block' : 'none';
                                            }
                                        @endphp
                                        <div id="schedule-date-picker"
                                            style="display: {{ $scheduleDisplayStyle }}; margin-top: 12px;">
                                            <label
                                                style="font-size: 14px; font-weight: 600; color: var(--header); margin-bottom: 8px; display: block;">Select
                                                Date & Time</label>
                                            <input type="datetime-local" name="schedule_date" id="schedule_date"
                                                class="form-control" style="width: 100%;" value="{{ $scheduleDateValue }}">
                                        </div>
                                    </div>

                                    <!-- Featured Image -->
                                    <div class="form-group">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <label class="mb-0">
                                                Featured Image
                                                <i class="fa-solid fa-sparkles" style="color: #228ddd; margin-left: 5px;"></i>
                                            </label>
                                            <div id="removeFeaturedImageContainer" class="{{ !empty($courseDataArray['featured_image']) ? '' : 'd-none' }}">
                                                <button type="button" class="btn btn-xs btn-link text-danger p-0 small" onclick="clearFeaturedImagePreview()">
                                                    <i class="fa-solid fa-trash-can me-1"></i>Remove
                                                </button>
                                            </div>
                                        </div>
                                        <input type="hidden" name="remove_featured_image" id="removeFeaturedImageFlag" value="0">
                                        <div class="image-upload-area">
                                            <input type="file" name="featured_image" id="featuredImage" accept="image/*"
                                                style="display: none;">
                                            <div class="image-preview" id="featuredImagePreview">
                                                @if(!empty($courseDataArray['featured_image']))
                                                    <div class="position-relative w-100 h-100" style="width:100%;height:100%;">
                                                        <img src="{{ $courseDataArray['featured_image'] }}" alt="Featured Image" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
                                                        <span class="badge bg-dark text-white" style="position:absolute;bottom:8px;right:8px;font-size:11px;opacity:0.9;">Click to replace</span>
                                                    </div>
                                                @else
                                                    <i class="fa-solid fa-image"></i>
                                                    <span>Click to upload</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Intro Video -->
                                    <div class="form-group">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <label class="mb-0">Intro Video</label>
                                            <div id="removeIntroVideoContainer" class="{{ !empty($courseDataArray['intro_video']) ? '' : 'd-none' }}">
                                                <button type="button" class="btn btn-xs btn-link text-danger p-0 small" onclick="clearIntroVideoPreview()">
                                                    <i class="fa-solid fa-trash-can me-1"></i>Remove
                                                </button>
                                            </div>
                                        </div>
                                        <input type="hidden" name="remove_intro_video" id="removeIntroVideoFlag" value="0">
                                        <input type="hidden" name="intro_video_path" id="introVideoPath" value="{{ $courseDataArray['intro_video_path'] ?? '' }}">
                                        <input type="hidden" name="intro_video_disk" id="introVideoDisk" value="{{ $courseDataArray['intro_video_disk'] ?? '' }}">
                                        <div class="video-upload-area">
                                            <input type="file" name="intro_video" id="introVideo" accept="video/*"
                                                style="display: none;">
                                            <div class="video-preview" id="introVideoPreview">
                                                @if(!empty($courseDataArray['intro_video']))
                                                    <div style="width:100%;border-radius:10px;overflow:hidden;background:#0f172a;border:2px solid #013BA6;">
                                                        <div style="padding:5px 10px;background:#013BA6;color:#F4ED2D;font-size:11px;font-weight:700;display:flex;justify-content:space-between;align-items:center;">
                                                            <span>SCLMS NATIVE OVERVIEW</span>
                                                            <span style="color:#fff;font-weight:600;cursor:pointer;text-decoration:underline;">Replace Video</span>
                                                        </div>
                                                        <video src="{{ $courseDataArray['intro_video'] }}" controls preload="metadata" style="width:100%;max-height:200px;display:block;background:#000;" onclick="event.stopPropagation();"></video>
                                                    </div>
                                                @else
                                                    <i class="fa-solid fa-video"></i>
                                                    <span>Upload video</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Pricing Model -->
                                    <div class="form-group">
                                        <label>Pricing Model</label>
                                        <div class="pricing-options">
                                            <label class="custom-control custom-control--radio">
                                                <input type="radio" name="pricing_model" value="free"
                                                    @isset($course){{ old('pricing_model', $course->pricing_model) === 'free' ? 'checked' : '' }}@else{{ old('pricing_model', 'free') === 'free' ? 'checked' : '' }}@endisset>
                                                <span class="control-indicator"></span>
                                                <span class="control-label">Free</span>
                                            </label>
                                            <label class="custom-control custom-control--radio">
                                                <input type="radio" name="pricing_model" value="paid"
                                                    @isset($course){{ old('pricing_model', $course->pricing_model) === 'paid' ? 'checked' : '' }}@else{{ old('pricing_model') === 'paid' ? 'checked' : '' }}@endisset>
                                                <span class="control-indicator"></span>
                                                <span class="control-label">Paid</span>
                                            </label>
                                        </div>
                                        @php
                                            $selectedPriceCurrency = normalize_currency_code(
                                                old('price_currency', isset($course) ? $course->getPriceCurrencyCode() : currency_code()),
                                                base_currency_code()
                                            );
                                            if (! in_array($selectedPriceCurrency, ['TZS', 'USD'], true)) {
                                                $selectedPriceCurrency = 'TZS';
                                            }
                                            $usdToTzsRate = usd_to_tzs_rate();
                                        @endphp
                                        <div class="pricing-fields" id="pricingFields" data-exchange-rate="{{ $usdToTzsRate }}"
                                            style="display: @isset($course){{ old('pricing_model', $course->pricing_model) === 'paid' ? 'block' : 'none' }}@else{{ old('pricing_model') === 'paid' ? 'block' : 'none' }}@endisset;">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-2 rounded border bg-light">
                                                <div class="d-flex align-items-center gap-3 flex-wrap">
                                                    <span class="font-weight-bold text-dark" style="font-size: 13px;">
                                                        <i class="fa-solid fa-coins mr-1 text-primary"></i> Price Currency:
                                                    </span>
                                                    <label class="mb-0 d-inline-flex align-items-center" style="cursor: pointer; gap: 6px; font-size: 13px; font-weight: 600;">
                                                        <input type="radio" name="price_currency" value="TZS" {{ $selectedPriceCurrency === 'TZS' ? 'checked' : '' }}>
                                                        <span>TSH (TZS)</span>
                                                    </label>
                                                    <label class="mb-0 d-inline-flex align-items-center" style="cursor: pointer; gap: 6px; font-size: 13px; font-weight: 600;">
                                                        <input type="radio" name="price_currency" value="USD" {{ $selectedPriceCurrency === 'USD' ? 'checked' : '' }}>
                                                        <span>USD ($)</span>
                                                    </label>
                                                </div>
                                                <small class="text-muted">
                                                    Exchange rate: <strong>1 USD = {{ number_format($usdToTzsRate, 0) }} TZS</strong>
                                                </small>
                                            </div>
                                            <div class="form-row">
                                                <div class="form-group">
                                                    <label>Regular Price</label>
                                                    <div class="price-input-wrapper">
                                                        <span class="currency lmsout-price-currency-symbol">{{ $selectedPriceCurrency === 'USD' ? '$' : 'TZS' }}</span>
                                                        <input type="number" name="regular_price" id="regularPriceInput" class="form-control"
                                                            step="0.01" min="0" placeholder="0.00"
                                                            value="@isset($course){{ old('regular_price', $course->regular_price) }}@else{{ old('regular_price') }}@endisset">
                                                    </div>
                                                </div>
                                                <div class="form-group">
                                                    <label>Sale Price</label>
                                                    <div class="price-input-wrapper">
                                                        <span class="currency lmsout-price-currency-symbol">{{ $selectedPriceCurrency === 'USD' ? '$' : 'TZS' }}</span>
                                                        <input type="number" name="sale_price" id="salePriceInput" class="form-control"
                                                            step="0.01" min="0" placeholder="0.00"
                                                            value="@isset($course){{ old('sale_price', $course->sale_price) }}@else{{ old('sale_price') }}@endisset">
                                                    </div>
                                                </div>
                                            </div>
                                            <div id="lmsout-price-conversion-preview" class="small text-muted mt-1"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Curriculum -->
                        <div class="builder-step" data-step="2">
                            <div class="step-header">
                                <i class="fa-solid fa-arrow-left" onclick="changeStep(1)"
                                    style="cursor: pointer; margin-right: 10px;"></i>
                                <h3>Curriculum</h3>
                            </div>

                            <div class="curriculum-container" id="curriculumContainer">
                                <!-- Topics will be added here dynamically -->
                            </div>

                            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mt-3">
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <button type="button" class="btn-add-topic" onclick="addTopic()">
                                        <i class="fa-solid fa-plus"></i>
                                        Add Module
                                    </button>
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold dropdown-toggle" id="curriculumTemplateDropdown" data-bs-toggle="dropdown" data-toggle="dropdown" aria-expanded="false" title="Insert reusable OUT/IEMT Module or Multi-Module Course Templates with interactive flashcards, tables, forums, checklists, assignments & quizzes">
                                            <i class="fa-solid fa-layer-group me-1"></i>
                                            Use Course / Module Template
                                        </button>
                                        <ul class="dropdown-menu shadow-sm border-0" aria-labelledby="curriculumTemplateDropdown" style="min-width: 310px;">
                                            <li class="px-3 py-1 small text-uppercase text-muted fw-bold" style="font-size:11px;letter-spacing:.04em;">Reusable OUT/IEMT Templates</li>
                                            <li>
                                                <button type="button" class="dropdown-item py-2" onclick="applyCurriculumTemplate('out_full_module')">
                                                    <div class="fw-semibold text-dark"><i class="fa-solid fa-cubes text-primary me-2"></i>OUT/IEMT Full Module (All Features)</div>
                                                    <div class="small text-muted">Sub-Topics, Video, Flashcards, Data Table, Forum, Checklist, Quiz &amp; Assignment</div>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item py-2" onclick="applyCurriculumTemplate('out_short_course_3m')">
                                                    <div class="fw-semibold text-dark"><i class="fa-solid fa-graduation-cap text-success me-2"></i>3-Module Short Course Starter</div>
                                                    <div class="small text-muted">Full 3-module course scaffold (Foundations &rarr; Applied &rarr; Capstone)</div>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item py-2" onclick="applyCurriculumTemplate('practical_lab')">
                                                    <div class="fw-semibold text-dark"><i class="fa-solid fa-flask text-info me-2"></i>Practical Lab / Workshop Module</div>
                                                    <div class="small text-muted">Video Demo, Collaborative Board, Skills Checklist &amp; Rubric Assignment</div>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item py-2" onclick="applyCurriculumTemplate('assessment_review')">
                                                    <div class="fw-semibold text-dark"><i class="fa-solid fa-clipboard-check text-warning me-2"></i>Revision &amp; Assessment Module</div>
                                                    <div class="small text-muted">Key Terms, Flashcards Game, Multi-Type Quiz &amp; Q&amp;A Forum</div>
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded border bg-light small text-muted">
                                    <i class="fa-solid fa-shield-halved text-primary"></i>
                                    <span><strong>SCLMS Sovereign Media &amp; Assessment Engine</strong> — Module &rarr; Sub-Topic structure; uploaded videos auto-transcode to Adaptive HLS.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Step 3: Additional -->
                        <div class="builder-step" data-step="3">
                            <div class="step-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center">
                                    <i class="fa-solid fa-arrow-left" onclick="changeStep(2)"
                                        style="cursor: pointer; margin-right: 10px;"></i>
                                    <h3 class="mb-0">Additional Settings</h3>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnAiFillAdditional" onclick="runAiFillAdditionalSettings()">
                                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i>AI Auto-Fill Tags, SEO, FAQs &amp; Objectives
                                </button>
                            </div>
                            <div id="aiAdditionalStatus" class="mb-2"></div>

                            <div class="additional-settings">
                                <div class="form-group">
                                    <label>Course Tags</label>
                                    <input type="text" name="tags" id="course_tags_input" class="form-control"
                                        placeholder="Enter tags separated by commas"
                                        value="@isset($course){{ old('tags', $course->tags) }}@else{{ old('tags') }}@endisset">
                                    <small class="form-hint">Separate tags with commas</small>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label>SEO Title</label>
                                        <input type="text" name="seo_title" id="seo_title_input" class="form-control"
                                            value="{{ old('seo_title', $course->seo_title ?? '') }}" placeholder="Search engine title">
                                    </div>
                                    <div class="form-group">
                                        <label>SEO Tags</label>
                                        <input type="text" name="seo_tags" id="seo_tags_input" class="form-control"
                                            value="{{ old('seo_tags', $course->seo_tags ?? '') }}" placeholder="keyword1, keyword2">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>SEO Description</label>
                                    <textarea name="seo_description" id="seo_description_input" class="form-control" rows="2" placeholder="Concise search meta description">{{ old('seo_description', $course->seo_description ?? '') }}</textarea>
                                </div>

                                <div class="form-group border rounded p-3 bg-light">
                                    <input type="hidden" name="faqs_present" value="1">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="mb-0"><i class="fa-solid fa-circle-question me-1 text-primary"></i>Course FAQs</label>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="addFaqRow()">
                                            <i class="fa-solid fa-plus me-1"></i>Add FAQ
                                        </button>
                                    </div>
                                    <div id="courseFaqsList">
                                        @php $existingFaqs = old('faqs', $courseDataArray['faqs'] ?? []); @endphp
                                        @foreach($existingFaqs as $fIdx => $faq)
                                            <div class="border rounded bg-white p-2 mb-2 faq-row">
                                                <div class="d-flex justify-content-between gap-2 mb-1">
                                                    <input type="text" name="faqs[{{ $fIdx }}][question]" class="form-control form-control-sm" placeholder="Question" value="{{ $faq['question'] ?? '' }}">
                                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.faq-row').remove()"><i class="fa-solid fa-xmark"></i></button>
                                                </div>
                                                <textarea name="faqs[{{ $fIdx }}][answer]" class="form-control form-control-sm" rows="2" placeholder="Answer">{{ $faq['answer'] ?? '' }}</textarea>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Course Category</label>
                                        <select name="course_category_id" id="course_category_id" class="form-control lms-searchable-select" data-search-placeholder="Search category..." data-max-visible="8">
                                            <option value="">Select Category</option>
                                            @foreach ($categoryOptions as $option)
                                                <option value="{{ $option->id }}"
                                                    {{ (string) $selectedCategoryId === (string) $option->id ? 'selected' : '' }}>
                                                    {{ $option->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if ($selectedCategoryLabel && !$selectedCategoryId)
                                            <small class="text-muted d-block mt-1">Current:
                                                {{ $selectedCategoryLabel }}</small>
                                        @endif
                                        @if ($categoryOptions->isEmpty())
                                            <small class="text-muted d-block mt-1">No categories available yet. Please contact
                                                the administrator.</small>
                                        @endif
                                        <input type="hidden" name="category_label" id="category_label"
                                            value="{{ $selectedCategoryLabel }}">
                                    </div>

                                    <div class="form-group col-md-6">
                                        <label>Course Subcategory</label>
                                        <select name="course_subcategory_id" id="course_subcategory_id" class="form-control lms-searchable-select" data-search-placeholder="Search subcategory..." data-max-visible="8">
                                            <option value="">Select Subcategory (Optional)</option>
                                            @foreach ($subcategoryOptions ?? [] as $subOpt)
                                                <option value="{{ $subOpt->id }}" data-parent-id="{{ $subOpt->parent_id }}"
                                                    {{ (string) ($selectedSubcategoryId ?? '') === (string) $subOpt->id ? 'selected' : '' }}>
                                                    {{ $subOpt->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Course Language</label>
                                    <select name="course_language_id" id="course_language_id" class="form-control">
                                        <option value="">Select Language</option>
                                        @foreach ($languageOptions as $option)
                                            <option value="{{ $option->id }}"
                                                {{ (string) $selectedLanguageId === (string) $option->id ? 'selected' : '' }}>
                                                {{ $option->name }}@if ($option->native_name)
                                                    ({{ $option->native_name }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($selectedLanguageLabel && !$selectedLanguageId)
                                        <small class="text-muted d-block mt-1">Current:
                                            {{ $selectedLanguageLabel }}</small>
                                    @endif
                                    @if ($languageOptions->isEmpty())
                                        <small class="text-muted d-block mt-1">No languages available yet. Please contact
                                            the administrator.</small>
                                    @endif
                                    <input type="hidden" name="language_label" id="language_label"
                                        value="{{ $selectedLanguageLabel }}">
                                </div>

                                <div class="form-group">
                                    <label>Course Requirements</label>
                                    <textarea name="requirements" class="form-control" rows="4"
                                        placeholder="List any prerequisites or requirements...">{{ isset($course) ? trim((string) old('requirements', $course->requirements)) : trim((string) old('requirements')) }}</textarea>
                                </div>

                                <div class="form-group">
                                    <label>Learning Objectives</label>
                                    <textarea name="objectives" class="form-control" rows="4"
                                        placeholder="What will students learn?">{{ isset($course) ? trim((string) old('objectives', $course->objectives)) : trim((string) old('objectives')) }}</textarea>
                                    <small class="form-hint">Separate objectives with new lines</small>
                                </div>
                            </div>
                        </div>

                        <!-- Navigation Buttons -->
                        <div class="builder-navigation">
                            <button type="button" class="btn-nav btn-prev" onclick="previousStep()" style="display: none;">
                                <i class="fa-solid fa-chevron-left"></i>
                                Previous
                            </button>
                            <button type="button" class="btn-nav btn-next" onclick="nextStep()">
                                Next
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    @push('styles')
        @if(!empty($isAdminBuilder))
            <link rel="stylesheet" href="{{ asset('assets/front/css/all.min.css') }}">
            <link rel="stylesheet" href="{{ asset('assets/front/css/instructor/style.css') }}?v={{ @filemtime(public_path('assets/front/css/instructor/style.css')) ?: time() }}">
            <style>
                :root {
                    --white: #ffffff;
                    --theme: #013ba6;
                    --theme-2: #228ddd;
                    --header: #141519;
                    --text: #27282C;
                    --border: #e2e8f0;
                    --box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
                }
                /* Admin Bootstrap 4 + Stisla compatibility for shared Course Builder */
                .section-bg { background: transparent; padding: 0; }
                .course-builder-layout { padding: 0; margin: 0; }
                .course-builder-main { width: 100%; background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
                .course-builder-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid #e9ecef; }
                .gap-2 { gap: 0.5rem !important; }
                .me-1 { margin-right: 0.25rem !important; }
                .me-2 { margin-right: 0.5rem !important; }
                .ms-1 { margin-left: 0.25rem !important; }
                .ms-2 { margin-left: 0.5rem !important; }
                .btn-close { background: transparent; border: 0; font-size: 1.25rem; line-height: 1; opacity: .75; cursor: pointer; }
                .btn-close::before { content: "\00d7"; }
                .form-select { display: block; width: 100%; height: calc(1.5em + .75rem + 2px); padding: .375rem .75rem; font-size: .875rem; color: #495057; background-color: #fff; border: 1px solid #ced4da; border-radius: .25rem; }
                .form-select-sm { height: calc(1.5em + .5rem + 2px); padding: .25rem .5rem; font-size: .8125rem; }
            </style>
        @endif
        <style>
            /* Searchable Native Dropdown Widget */
            .lms-ss-wrap { position: relative; width: 100%; }
            .lms-ss-trigger {
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 0.375rem 0.65rem;
                font-size: 0.85rem;
                color: #1e293b;
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                cursor: pointer;
                text-align: left;
                min-height: 34px;
            }
            .lms-ss-trigger:hover { border-color: #013ba6; }
            .lms-ss-trigger:disabled { background: #f1f5f9; opacity: 0.7; cursor: not-allowed; }
            .lms-ss-trigger-label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }
            .lms-ss-panel {
                position: absolute;
                top: calc(100% + 4px);
                left: 0;
                right: 0;
                z-index: 1060;
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
                padding: 6px;
                display: none;
            }
            .lms-ss-panel.open { display: block; }
            .lms-ss-list { max-height: 210px; overflow-y: auto; margin-top: 6px; }
            .lms-ss-option {
                padding: 6px 10px;
                font-size: 0.82rem;
                border-radius: 5px;
                cursor: pointer;
                color: #1e293b;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .lms-ss-option:hover { background: #eff6ff; color: #013ba6; }
            .lms-ss-option.active { background: #013ba6; color: #ffffff; font-weight: 600; }
            .lms-ss-meta { font-size: 0.72rem; color: #64748b; padding: 4px 8px 2px; border-top: 1px solid #f1f5f9; margin-top: 4px; }
            .nice-select.lms-searchable-select { display: none !important; }
        </style>
        <style>
            .rich-editor-wrapper {
                position: relative;
            }

            .rich-editor-loading-overlay {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(229, 70, 192, 0.15);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                z-index: 10;
                backdrop-filter: blur(2px);
                border-radius: 8px;
            }

            .ai-spinner {
                width: 40px;
                height: 40px;
                border: 4px solid #f3f3f3;
                border-top: 4px solid #228ddd;
                /* Using the theme secondary color */
                border-radius: 50%;
                animation: spin 1s linear infinite;
                margin-bottom: 15px;
            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }

                100% {
                    transform: rotate(360deg);
                }
            }

            .ai-loading-text {
                color: #333;
                font-weight: 500;
                font-size: 14px;
                animation: pulse 1.5s infinite;
            }

            @keyframes pulse {
                0% {
                    opacity: 0.6;
                }

                50% {
                    opacity: 1;
                }

                100% {
                    opacity: 0.6;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script src="{{ asset('assets/front/js/quill.js') }}"></script>
        <link href="{{ asset('assets/front/css/quill.snow.css') }}" rel="stylesheet">
        <script src="{{ asset('assets/front/js/Sortable.min.js') }}"></script>
        @isset($courseDataArray)
            <script>
                const courseData = {!! json_encode($courseDataArray) !!};
            </script>
        @endisset
        <script src="{{ asset('assets/front/js/instructor/course-builder.js') }}?v={{ @filemtime(public_path('assets/front/js/instructor/course-builder.js')) ?: time() }}"></script>
        <script>
            window.notifyBuilder = function (message, type = 'warning') {
                if (window.ToastMagic && typeof window.ToastMagic[type] === 'function') {
                    window.ToastMagic[type](message);
                    return;
                }
                if (window.ToastMagic && typeof window.ToastMagic.info === 'function') {
                    window.ToastMagic.info(message);
                    return;
                }
                const prev = document.getElementById('aiCoursePreview');
                if (prev) {
                    const cls = type === 'error' ? 'text-danger' : 'text-warning';
                    prev.innerHTML = `<div class="${cls} small fw-semibold">${message}</div>`;
                }
            };

            document.addEventListener('DOMContentLoaded', function () {
                const categorySelect = document.getElementById('course_category_id');
                const categoryLabel = document.getElementById('category_label');
                const languageSelect = document.getElementById('course_language_id');
                const languageLabel = document.getElementById('language_label');

                if (categorySelect && categoryLabel) {
                    categorySelect.addEventListener('change', function () {
                        const selected = this.selectedOptions[0];
                        categoryLabel.value = selected ? selected.text.trim() : '';
                    });
                }

                if (languageSelect && languageLabel) {
                    languageSelect.addEventListener('change', function () {
                        const selected = this.selectedOptions[0];
                        languageLabel.value = selected ? selected.text.trim() : '';
                    });
                }

                // AI Description Generation
                const generateBtn = document.getElementById('generateDescriptionBtn');
                if (generateBtn) {
                    generateBtn.addEventListener('click', function () {
                        const titleInput = document.querySelector('input[name="title"]');
                        const title = titleInput.value.trim();

                        if (!title) {
                            window.notifyBuilder('Please enter a course title first.', 'warning');
                            titleInput.focus();
                            return;
                        }

                        // Show button loading state
                        const originalText = generateBtn.innerHTML;
                        generateBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generating...';
                        generateBtn.disabled = true;

                        // Show editor loading overlay
                        const editorWrapper = document.querySelector('.rich-editor-wrapper');
                        let overlay = editorWrapper.querySelector('.rich-editor-loading-overlay');
                        if (!overlay) {
                            overlay = document.createElement('div');
                            overlay.className = 'rich-editor-loading-overlay';
                            overlay.innerHTML = `
                                                                        <div class="ai-spinner"></div>
                                                                        <div class="ai-loading-text">Generating Description with AI...</div>
                                                                    `;
                            editorWrapper.appendChild(overlay);
                        }
                        overlay.style.display = 'flex';

                        const collectCourseAiContext = function () {
                            const catSel = document.getElementById('course_category_id');
                            const subCatSel = document.getElementById('course_subcategory_id');
                            const langSel = document.getElementById('course_language_id');
                            const diffSel = document.querySelector('select[name="difficulty"]');
                            const notesHtml = window.quillEditor
                                ? window.quillEditor.root.innerHTML
                                : (document.querySelector('textarea[name="description"]')?.value || '');
                            const topicList = (typeof topics !== 'undefined' && Array.isArray(topics))
                                ? topics.map(t => ({
                                    title: t?.title || '',
                                    lessons: Array.isArray(t?.lessons) ? t.lessons.map(l => l?.title || '').filter(Boolean) : []
                                })).filter(t => t.title)
                                : [];

                            return {
                                title: title,
                                category: catSel?.value ? catSel.selectedOptions[0].text.trim() : '',
                                subcategory: subCatSel?.value ? subCatSel.selectedOptions[0].text.trim() : '',
                                language: langSel?.value ? langSel.selectedOptions[0].text.trim() : '',
                                difficulty: diffSel?.value || 'intermediate',
                                topics: topicList,
                                existing_notes: notesHtml
                            };
                        };

                        fetch(window.courseBuilderRoutes.generateDescription, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify(collectCourseAiContext())
                        })
                            .then(async response => {
                                const text = await response.text();
                                let data = {};
                                try { data = text ? JSON.parse(text) : {}; } catch (e) { throw new Error(`HTTP ${response.status}`); }
                                if (!response.ok) { throw new Error(data.message || `HTTP ${response.status}`); }
                                return data;
                            })
                            .then(data => {
                                if (data.success) {
                                    // Update Quill editor
                                    if (window.quillEditor) {
                                        // Use Quill API to set content
                                        window.quillEditor.clipboard.dangerouslyPasteHTML(data.description);
                                    } else {
                                        // Fallback to DOM manipulation
                                        const quill = document.querySelector('.ql-editor');
                                        if (quill) {
                                            quill.innerHTML = data.description;
                                        }
                                    }

                                    // Update textarea
                                    const textarea = document.querySelector('textarea[name="description"]');
                                    if (textarea) {
                                        textarea.value = data.description;
                                    }
                                } else {
                                    window.notifyBuilder(data.message || 'Failed to generate description.', 'error');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                window.notifyBuilder(error.message || 'An error occurred while generating the description.', 'error');
                            })
                            .finally(() => {
                                // Reset button
                                generateBtn.innerHTML = originalText;
                                generateBtn.disabled = false;
                                // Hide overlay
                                if (overlay) {
                                    overlay.style.display = 'none';
                                }
                            });
                    });
                }
            });

            window.isAdminBuilder = {{ !empty($isAdminBuilder) ? 'true' : 'false' }};
            window.courseBuilderRoutes = {
                coursesIndex: "{{ !empty($isAdminBuilder) ? route('admin.courses.index') : route('instructor.courses') }}",
                liveClasses: "{{ !empty($isAdminBuilder) ? route('admin.courses.index') : route('instructor.live-classes.index') }}",
                generateDescription: "{{ !empty($isAdminBuilder) ? route('admin.courses.generate-description') : route('instructor.courses.generate-description') }}",
                aiSuggestPrompts: "{{ !empty($isAdminBuilder) ? route('admin.api.ai.suggest-prompts') : route('instructor.api.ai.suggest-prompts') }}",
                uploadEditorMedia: "{{ !empty($isAdminBuilder) ? route('admin.courses.upload-editor-media') : route('instructor.courses.upload-editor-media') }}",
                uploadLessonVideo: "{{ !empty($isAdminBuilder) ? route('admin.courses.upload-lesson-video') : route('instructor.courses.upload-lesson-video') }}",
                aiBuilder: "{{ !empty($isAdminBuilder) ? route('admin.courses.ai-builder') : route('instructor.courses.ai-builder') }}",
                aiCreate: "{{ !empty($isAdminBuilder) ? route('admin.courses.ai-create') : route('instructor.courses.ai-create') }}",
                aiStudio: "{{ !empty($isAdminBuilder) ? route('admin.courses.ai-studio') : route('instructor.courses.ai-studio') }}",
                aiImage: "{{ !empty($isAdminBuilder) ? route('admin.courses.ai-image') : route('instructor.courses.ai-image') }}",
                aiOcr: "{{ !empty($isAdminBuilder) ? route('admin.courses.ai-ocr') : route('instructor.courses.ai-ocr') }}",
                aiResearch: "{{ !empty($isAdminBuilder) ? route('admin.courses.ai-research') : route('instructor.courses.ai-research') }}",
                moodleCourses: "{{ !empty($isAdminBuilder) ? route('admin.courses.moodle-courses') : route('instructor.courses.moodle-courses') }}",
                moodleContentsBase: "{{ !empty($isAdminBuilder) ? url('/admin/courses/moodle-courses') : url('/instructor/courses/moodle-courses') }}",
                lessonsBase: "{{ !empty($isAdminBuilder) ? url('/admin/courses/lessons') : url('/instructor/courses/lessons') }}",
                questionBanksList: "{{ !empty($isAdminBuilder) ? route('admin.question-banks.list-json') : route('instructor.question-banks.list-json') }}",
                csrf: "{{ csrf_token() }}"
            };

            function focusUnifiedAiBuilder() {
                if (typeof changeStep === 'function') changeStep(1);
                const card = document.getElementById('unifiedAiCourseBuilderCard');
                const body = document.getElementById('unifiedAiBuilderBody');
                if (body) body.classList.remove('d-none');
                if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                document.getElementById('aiCoursePrompt')?.focus();
            }

            // Debounced Auto-Prompt Suggestion Engine listening to #course-title
            (function initCoursePromptSuggestions() {
                let promptDebounce = null;
                const wolinetAiReady = {{ app(\App\Services\WolinetAiService::class)->isConfigured() ? 'true' : 'false' }};
                async function fetchSuggestionsForTitle(title) {
                    const clean = (title || '').trim();
                    const pillsEl = document.getElementById('aiPromptPills');
                    const statusEl = document.getElementById('aiPromptSuggestStatus');
                    if (!wolinetAiReady) {
                        if (pillsEl) pillsEl.innerHTML = '';
                        if (statusEl) statusEl.textContent = 'Configure Wolinet AI API key in Ecosystem Settings to enable live prompt suggestions.';
                        return;
                    }
                    if (!pillsEl || clean.length < 3) {
                        if (pillsEl) pillsEl.innerHTML = '';
                        if (statusEl) statusEl.textContent = 'Type a course title below to auto-suggest tailored prompts';
                        return;
                    }
                    if (statusEl) statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Suggesting prompts...';
                    try {
                        const catSel = document.getElementById('course_category_id');
                        const subCatSel = document.getElementById('course_subcategory_id');
                        const langSel = document.getElementById('course_language_id');
                        const diffSel = document.querySelector('select[name="difficulty"]');
                        const res = await fetch(window.courseBuilderRoutes.aiSuggestPrompts, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.courseBuilderRoutes.csrf },
                            body: JSON.stringify({
                                title: clean,
                                category: catSel?.selectedOptions?.[0]?.value ? catSel.selectedOptions[0].text.trim() : '',
                                subcategory: subCatSel?.selectedOptions?.[0]?.value ? subCatSel.selectedOptions[0].text.trim() : '',
                                language: langSel?.selectedOptions?.[0]?.value ? langSel.selectedOptions[0].text.trim() : '',
                                difficulty: diffSel?.value || 'intermediate'
                            })
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            pillsEl.innerHTML = '';
                            if (statusEl) statusEl.innerHTML = `<span class="text-danger">${data.message || 'Unable to fetch AI prompt suggestions.'}</span>`;
                            return;
                        }
                        const list = Array.isArray(data.suggestions) ? data.suggestions : [];
                        pillsEl.innerHTML = '';
                        window._suggestedPromptsMap = {};
                        list.forEach((item, idx) => {
                            window._suggestedPromptsMap[idx] = item.prompt || '';
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'ai-prompt-pill';
                            btn.innerHTML = `<i class="fa-solid fa-bolt"></i><span>${item.label || 'Suggested Prompt'}</span>`;
                            btn.onclick = function () {
                                const box = document.getElementById('aiCoursePrompt');
                                if (box) {
                                    box.value = window._suggestedPromptsMap[idx] || '';
                                    box.focus();
                                }
                            };
                            pillsEl.appendChild(btn);
                        });
                        if (statusEl) statusEl.textContent = list.length ? 'Click a pill to fill prompt:' : '';
                        const promptEl = document.getElementById('aiCoursePrompt');
                        if (promptEl && !promptEl.value.trim() && list[0]?.prompt) {
                            promptEl.value = list[0].prompt;
                        }
                    } catch (e) {
                        if (statusEl) statusEl.textContent = '';
                    }
                }

                document.addEventListener('DOMContentLoaded', function () {
                    const titleInput = document.getElementById('course-title');
                    if (!titleInput) return;
                    titleInput.addEventListener('input', function () {
                        clearTimeout(promptDebounce);
                        promptDebounce = setTimeout(() => fetchSuggestionsForTitle(titleInput.value), 550);
                    });
                    if (titleInput.value.trim().length >= 3) {
                        fetchSuggestionsForTitle(titleInput.value);
                    }
                });
            })();

            function insertHtmlTablePrompt(quillTarget) {
                const rowsStr = prompt('Table rows (e.g. 3):', '3');
                const colsStr = prompt('Table columns (e.g. 3):', '3');
                const rows = Math.max(1, Math.min(12, parseInt(rowsStr || '3', 10) || 3));
                const cols = Math.max(1, Math.min(8, parseInt(colsStr || '3', 10) || 3));
                let ths = '';
                for (let c = 1; c <= cols; c++) ths += `<th>Column ${c}</th>`;
                let trs = '';
                for (let r = 1; r <= rows; r++) {
                    trs += '<tr>' + Array.from({ length: cols }, () => '<td>Cell</td>').join('') + '</tr>';
                }
                const tableHtml = `<table class="table table-bordered table-sm"><thead><tr>${ths}</tr></thead><tbody>${trs}</tbody></table><p><br></p>`;
                if (quillTarget && quillTarget.root) {
                    quillTarget.clipboard.dangerouslyPasteHTML(quillTarget.root.innerHTML + tableHtml);
                } else {
                    const richModalBody = document.getElementById('richLessonHtmlEditor');
                    if (richModalBody) richModalBody.innerHTML += tableHtml;
                }
            }

            function triggerEditorVaultUpload(quillTarget, targetElement) {
                const picker = document.createElement('input');
                picker.type = 'file';
                picker.accept = 'image/*,audio/*,.pdf,.docx,.pptx,.zip,.txt,.csv';
                picker.onchange = async function () {
                    const file = picker.files?.[0];
                    if (!file) return;
                    const fd = new FormData();
                    fd.append('file', file);
                    try {
                        const res = await fetch(window.courseBuilderRoutes.uploadEditorMedia, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': window.courseBuilderRoutes.csrf, 'Accept': 'application/json' },
                            body: fd
                        });
                        const data = await res.json();
                        if (!data.success || !data.url) {
                            window.notifyBuilder(data.message || 'Upload failed.', 'error');
                            return;
                        }
                        let embedHtml = '';
                        if ((data.mime_type || '').startsWith('image/')) {
                            embedHtml = `<p><img src="${data.url}" alt="${data.original_name || ''}" style="max-width:100%;border-radius:8px;"></p>`;
                        } else if ((data.mime_type || '').startsWith('audio/')) {
                            embedHtml = `<p><audio controls src="${data.url}" style="width:100%;"></audio></p>`;
                        } else {
                            embedHtml = `<p><a href="${data.url}" target="_blank" rel="noopener"><i class="fa-solid fa-paperclip"></i> ${data.original_name || 'Download File'}</a></p>`;
                        }
                        if (quillTarget && quillTarget.root) {
                            quillTarget.clipboard.dangerouslyPasteHTML(quillTarget.root.innerHTML + embedHtml);
                        } else if (targetElement) {
                            targetElement.innerHTML += embedHtml;
                        }
                    } catch (e) {
                        window.notifyBuilder('Media vault upload failed.', 'error');
                    }
                };
                picker.click();
            }

            function openBuilderModal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                if (el.parentElement !== document.body) {
                    document.body.appendChild(el);
                }
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal && typeof bootstrap.Modal.getOrCreateInstance === 'function') {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                } else if (window.jQuery && typeof jQuery(el).modal === 'function') {
                    jQuery(el).modal('show');
                } else {
                    el.classList.add('show');
                    el.style.display = 'block';
                }
            }

            function closeBuilderModal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal && typeof bootstrap.Modal.getInstance === 'function') {
                    bootstrap.Modal.getInstance(el)?.hide();
                } else if (window.jQuery && typeof jQuery(el).modal === 'function') {
                    jQuery(el).modal('hide');
                } else {
                    el.classList.remove('show');
                    el.style.display = 'none';
                }
            }

            window.approvedInstructorsCatalog = @json(($instructorsList ?? collect())->filter(fn ($u) => ($u->role ?? 'instructor') === 'instructor')->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->values());

            function initSearchableSelect(selectEl) {
                if (!selectEl || selectEl.dataset.lmsSearchReady === '1') return;
                selectEl.dataset.lmsSearchReady = '1';

                const maxVisible = parseInt(selectEl.dataset.maxVisible || '8', 10) || 8;
                const searchPlaceholder = selectEl.dataset.searchPlaceholder || 'Search...';
                const isDisabled = selectEl.disabled;

                // Remove nice-select sibling if front layout wrapped it
                if (selectEl.nextElementSibling && selectEl.nextElementSibling.classList.contains('nice-select')) {
                    selectEl.nextElementSibling.remove();
                }
                selectEl.style.display = 'none';

                const wrap = document.createElement('div');
                wrap.className = 'lms-ss-wrap';

                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'lms-ss-trigger';
                trigger.disabled = isDisabled;
                trigger.innerHTML = '<span class="lms-ss-trigger-label"></span><i class="fa-solid fa-chevron-down text-muted" style="font-size:11px;"></i>';

                const panel = document.createElement('div');
                panel.className = 'lms-ss-panel';

                const searchInput = document.createElement('input');
                searchInput.type = 'search';
                searchInput.className = 'form-control form-control-sm';
                searchInput.placeholder = searchPlaceholder;

                const listEl = document.createElement('div');
                listEl.className = 'lms-ss-list';

                const metaEl = document.createElement('div');
                metaEl.className = 'lms-ss-meta';

                panel.appendChild(searchInput);
                panel.appendChild(listEl);
                panel.appendChild(metaEl);
                wrap.appendChild(trigger);
                wrap.appendChild(panel);
                selectEl.parentNode.insertBefore(wrap, selectEl.nextSibling);

                function updateTriggerLabel() {
                    const selOpt = selectEl.options[selectEl.selectedIndex];
                    const lbl = trigger.querySelector('.lms-ss-trigger-label');
                    if (lbl) lbl.textContent = selOpt ? selOpt.text.trim() : 'Select...';
                }

                function renderOptions(query) {
                    const q = (query || '').trim().toLowerCase();
                    const allOpts = Array.from(selectEl.options).filter(opt => !opt.hidden && !opt.disabled);
                    const matched = q
                        ? allOpts.filter(opt => opt.text.toLowerCase().includes(q) || opt.value.toLowerCase().includes(q))
                        : allOpts;
                    const shown = matched.slice(0, maxVisible);

                    listEl.innerHTML = '';
                    if (shown.length === 0) {
                        listEl.innerHTML = '<div class="small text-muted px-2 py-2">No matching options found.</div>';
                    } else {
                        shown.forEach(opt => {
                            const item = document.createElement('div');
                            item.className = 'lms-ss-option' + (opt.value === selectEl.value ? ' active' : '');
                            item.textContent = opt.text.trim();
                            item.onclick = function () {
                                selectEl.value = opt.value;
                                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                                updateTriggerLabel();
                                panel.classList.remove('open');
                            };
                            listEl.appendChild(item);
                        });
                    }

                    if (matched.length > maxVisible) {
                        metaEl.style.display = 'block';
                        metaEl.textContent = `Showing ${shown.length} of ${matched.length} matches — type to narrow search`;
                    } else if (allOpts.length > maxVisible && !q) {
                        metaEl.style.display = 'block';
                        metaEl.textContent = `Showing ${shown.length} of ${allOpts.length} — type to search`;
                    } else {
                        metaEl.style.display = 'none';
                    }
                }

                trigger.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (isDisabled) return;
                    const wasOpen = panel.classList.contains('open');
                    document.querySelectorAll('.lms-ss-panel.open').forEach(p => p.classList.remove('open'));
                    if (!wasOpen) {
                        panel.classList.add('open');
                        searchInput.value = '';
                        renderOptions('');
                        setTimeout(() => searchInput.focus(), 10);
                    }
                });

                searchInput.addEventListener('input', function () {
                    renderOptions(this.value);
                });
                panel.addEventListener('click', function (e) { e.stopPropagation(); });
                selectEl.addEventListener('change', updateTriggerLabel);
                updateTriggerLabel();
            }

            document.addEventListener('click', function () {
                document.querySelectorAll('.lms-ss-panel.open').forEach(p => p.classList.remove('open'));
            });

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('select.lms-searchable-select').forEach(initSearchableSelect);

                const branchSel = document.getElementById('default_branch_id');
                const venueSel = document.getElementById('default_venue_id');
                if (branchSel && venueSel) {
                    const syncVenueFilter = () => {
                        const bId = branchSel.value;
                        Array.from(venueSel.options).forEach(opt => {
                            if (!opt.value) { opt.hidden = false; return; }
                            const optBranch = opt.getAttribute('data-branch-id') || '';
                            opt.hidden = Boolean(bId && optBranch && optBranch !== bId);
                        });
                        if (venueSel.selectedOptions[0]?.hidden) {
                            venueSel.value = '';
                            venueSel.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    };
                    branchSel.addEventListener('change', syncVenueFilter);
                    syncVenueFilter();
                }

                // Category -> Subcategory filter & Stage 1 AI Builder bidirectional sync
                function filterSubcategories(catEl, subEl) {
                    if (!catEl || !subEl) return;
                    const catId = catEl.value;
                    Array.from(subEl.options).forEach(opt => {
                        if (!opt.value) { opt.hidden = false; return; }
                        const pId = opt.getAttribute('data-parent-id') || '';
                        opt.hidden = Boolean(catId && pId !== catId);
                    });
                    if (subEl.selectedOptions[0]?.hidden) {
                        subEl.value = '';
                        subEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }

                const aiCat = document.getElementById('aiCourseCategoryId');
                const aiSub = document.getElementById('aiCourseSubcategoryId');
                const aiLang = document.getElementById('aiCourseLanguageId');
                const mainCat = document.getElementById('course_category_id');
                const mainSub = document.getElementById('course_subcategory_id');
                const mainLang = document.getElementById('course_language_id');

                filterSubcategories(aiCat, aiSub);
                filterSubcategories(mainCat, mainSub);

                const linkPair = (src, dst, cb) => {
                    if (!src || !dst) return;
                    src.addEventListener('change', () => {
                        if (dst.value !== src.value) {
                            dst.value = src.value;
                            dst.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        if (cb) cb();
                    });
                };

                linkPair(aiCat, mainCat, () => { filterSubcategories(aiCat, aiSub); filterSubcategories(mainCat, mainSub); });
                linkPair(mainCat, aiCat, () => { filterSubcategories(mainCat, mainSub); filterSubcategories(aiCat, aiSub); });
                linkPair(aiSub, mainSub);
                linkPair(mainSub, aiSub);
                linkPair(aiLang, mainLang);
                linkPair(mainLang, aiLang);
            });

            function clearFeaturedImagePreview() {
                const input = document.getElementById('featuredImage');
                if (input) input.value = '';
                const flag = document.getElementById('removeFeaturedImageFlag');
                if (flag) flag.value = '1';
                const prev = document.getElementById('featuredImagePreview');
                if (prev) prev.innerHTML = '<i class="fa-solid fa-image"></i><span>Click to upload</span>';
                document.getElementById('removeFeaturedImageContainer')?.classList.add('d-none');
            }

            function clearIntroVideoPreview() {
                const input = document.getElementById('introVideo');
                if (input) input.value = '';
                const pathInput = document.getElementById('introVideoPath');
                if (pathInput) pathInput.value = '';
                const diskInput = document.getElementById('introVideoDisk');
                if (diskInput) diskInput.value = '';
                const flag = document.getElementById('removeIntroVideoFlag');
                if (flag) flag.value = '1';
                const prev = document.getElementById('introVideoPreview');
                if (prev) prev.innerHTML = '<i class="fa-solid fa-video"></i><span>Upload video</span>';
                document.getElementById('removeIntroVideoContainer')?.classList.add('d-none');
            }

            let coInstructorIdx = document.querySelectorAll('.co-instructor-row').length;
            function addCoInstructorRow() {
                const container = document.getElementById('coInstructorsList');
                if (!container) return;
                const row = document.createElement('div');
                row.className = 'row g-2 align-items-center mb-2 co-instructor-row';
                const optionsHtml = ['<option value="">-- Select Instructor --</option>']
                    .concat((window.approvedInstructorsCatalog || []).map(inst =>
                        `<option value="${String(inst.email).replace(/"/g, '&quot;')}">${inst.name} (${inst.email})</option>`
                    )).join('');
                row.innerHTML = `
                    <div class="col-md-5"><select name="co_instructors[${coInstructorIdx}][email]" class="form-control form-control-sm lms-searchable-select" data-search-placeholder="Search approved instructor..." data-max-visible="6">${optionsHtml}</select></div>
                    <div class="col-md-3"><div class="input-group input-group-sm"><input type="number" name="co_instructors[${coInstructorIdx}][revenue_share]" class="form-control" min="0" max="100" step="0.5" value="0"><span class="input-group-text">%</span></div></div>
                    <div class="col-md-3"><label class="form-check-label small d-flex align-items-center gap-1 mb-0"><input type="checkbox" name="co_instructors[${coInstructorIdx}][can_edit]" value="1" class="form-check-input mt-0">Can edit</label></div>
                    <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.co-instructor-row').remove()" title="Remove"><i class="fa-solid fa-xmark"></i></button></div>
                `;
                container.appendChild(row);
                const sel = row.querySelector('select.lms-searchable-select');
                if (sel) initSearchableSelect(sel);
                coInstructorIdx++;
            }

            let faqIdx = document.querySelectorAll('.faq-row').length;
            function addFaqRow(q = '', a = '') {
                const container = document.getElementById('courseFaqsList');
                if (!container) return;
                const row = document.createElement('div');
                row.className = 'border rounded bg-white p-2 mb-2 faq-row';
                row.innerHTML = `
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <input type="text" name="faqs[${faqIdx}][question]" class="form-control form-control-sm" placeholder="Question" value="${q.replace(/"/g, '&quot;')}">
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.faq-row').remove()"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <textarea name="faqs[${faqIdx}][answer]" class="form-control form-control-sm" rows="2" placeholder="Answer">${a}</textarea>
                `;
                container.appendChild(row);
                faqIdx++;
            }

            let lastAiCourseDraft = null;
            async function runAiCourseBuilder() {
                const promptEl = document.getElementById('aiCoursePrompt');
                const docEl = document.getElementById('aiCourseDoc');
                const refUrlEl = document.getElementById('aiCourseRefUrl');
                const previewEl = document.getElementById('aiCoursePreview');
                const applyBtn = document.getElementById('applyAiCourseBtn');
                const titleInput = document.getElementById('course-title');
                const prompt = (promptEl?.value.trim()) || (titleInput?.value.trim() ? `Create a complete structured course for "${titleInput.value.trim()}" with modules, lessons, interactive activities, quizzes, and capstone assignment.` : '');
                if (!prompt) { window.notifyBuilder('Enter a Course Title or Course Prompt first.', 'warning'); return; }
                if (promptEl && !promptEl.value.trim()) promptEl.value = prompt;
                const fd = new FormData();
                fd.append('prompt', prompt);
                if (titleInput?.value.trim()) fd.append('title', titleInput.value.trim());
                const catSel = document.getElementById('course_category_id');
                const langSel = document.getElementById('course_language_id');
                const diffSel = document.querySelector('select[name="difficulty"]');
                if (catSel?.value) fd.append('category', catSel.selectedOptions[0].text.trim());
                if (langSel?.value) fd.append('language', langSel.selectedOptions[0].text.trim());
                if (diffSel?.value) fd.append('difficulty', diffSel.value);
                if (docEl?.files?.[0]) fd.append('document', docEl.files[0]);
                if (refUrlEl?.value.trim()) fd.append('reference_url', refUrlEl.value.trim());
                previewEl.innerHTML = '<div class="text-muted small"><i class="fa-solid fa-spinner fa-spin me-1"></i>Drafting full course...</div>';
                try {
                    const res = await fetch(window.courseBuilderRoutes.aiBuilder, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': window.courseBuilderRoutes.csrf, 'Accept': 'application/json' },
                        body: fd
                    });
                    const rawText = await res.text();
                    let data = {};
                    try { data = rawText ? JSON.parse(rawText) : {}; } catch (err) { throw new Error(`HTTP ${res.status}`); }
                    if (!res.ok || !data.success || !data.draft) { previewEl.innerHTML = `<div class="text-danger small">${data.message || 'Failed to draft course.'}</div>`; return; }
                    lastAiCourseDraft = data.draft;
                    const draftTopics = Array.isArray(data.draft.topics) ? data.draft.topics : [];
                    const totalLessons = draftTopics.reduce((acc, t) => acc + ((t.lessons || []).length), 0);
                    const totalQuizzes = draftTopics.reduce((acc, t) => acc + ((t.quizzes || []).length), 0);
                    const totalAssignments = draftTopics.reduce((acc, t) => acc + ((t.assignments || []).length), 0);
                    const totalFaqs = Array.isArray(data.draft.faqs) ? data.draft.faqs.length : 0;
                    const srcBadge = '<span class="badge badge-success bg-success">Wolinet AI Draft</span>';
                    previewEl.innerHTML = `
                        <div class="border rounded p-2 bg-light small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>${data.draft.title || ''}</strong>
                                ${srcBadge}
                            </div>
                            <div><strong>Difficulty:</strong> ${data.draft.difficulty || 'intermediate'} &middot; <strong>Duration:</strong> ${data.draft.duration_label || '4 Weeks'}</div>
                            <div class="mt-1"><strong>Curriculum:</strong> ${draftTopics.length} Modules &middot; ${totalLessons} Lessons &middot; ${totalQuizzes} Quizzes &middot; ${totalAssignments} Assignments &middot; ${totalFaqs} FAQs</div>
                            <div class="mt-1"><strong>SEO Tags:</strong> ${data.draft.seo_tags || ''}</div>
                        </div>`;
                    applyBtn.disabled = false;
                } catch (e) {
                    previewEl.innerHTML = '<div class="text-danger small">Error connecting to AI Course Builder.</div>';
                }
            }

            async function createFullAiCourse() {
                const promptEl = document.getElementById('aiCoursePrompt');
                const docEl = document.getElementById('aiCourseDoc');
                const refUrlEl = document.getElementById('aiCourseRefUrl');
                const previewEl = document.getElementById('aiCoursePreview');
                const createBtn = document.getElementById('createFullAiCourseBtn');
                const titleInput = document.getElementById('course-title');
                const prompt = (promptEl?.value.trim()) || (titleInput?.value.trim() ? `Create a complete structured course for "${titleInput.value.trim()}" with modules, rich lessons, interactive activities, quizzes, and capstone assignment.` : '');

                if (!prompt && !lastAiCourseDraft) {
                    window.notifyBuilder('Enter a Course Title or Course Prompt first.', 'warning');
                    promptEl?.focus();
                    return;
                }

                const fd = new FormData();
                if (titleInput?.value.trim()) fd.append('title', titleInput.value.trim());
                if (prompt) fd.append('prompt', prompt);
                if (lastAiCourseDraft) fd.append('draft_json', JSON.stringify(lastAiCourseDraft));
                if (docEl?.files?.[0]) fd.append('document', docEl.files[0]);
                if (refUrlEl?.value.trim()) fd.append('reference_url', refUrlEl.value.trim());

                fd.append('delivery_mode', document.getElementById('aiCourseDeliveryMode')?.value || 'online');
                fd.append('pricing_model', document.getElementById('aiCoursePricingModel')?.value || 'free');
                fd.append('regular_price', document.getElementById('aiCoursePrice')?.value || '0');
                fd.append('status', document.getElementById('aiCourseStatus')?.value || 'draft');
                if (document.getElementById('aiCourseGenerateCover')?.checked) {
                    fd.append('generate_cover', '1');
                }
                const catSelect = document.getElementById('aiCourseCategoryId') || document.getElementById('course_category_id');
                const subSelect = document.getElementById('aiCourseSubcategoryId') || document.getElementById('course_subcategory_id');
                const langSelect = document.getElementById('aiCourseLanguageId') || document.getElementById('course_language_id');
                const diffSelect = document.querySelector('select[name="difficulty"]');
                const selectedCat = catSelect?.value || document.getElementById('course_category_id')?.value;
                const selectedSub = subSelect?.value || document.getElementById('course_subcategory_id')?.value;
                const selectedLang = langSelect?.value || document.getElementById('course_language_id')?.value;
                if (selectedCat) {
                    fd.append('course_category_id', selectedCat);
                    const catText = catSelect?.options?.[catSelect.selectedIndex]?.text?.trim();
                    if (catText && !catText.startsWith('--')) fd.append('category', catText);
                }
                if (selectedSub) {
                    fd.append('course_subcategory_id', selectedSub);
                    const subText = subSelect?.options?.[subSelect.selectedIndex]?.text?.trim();
                    if (subText && !subText.startsWith('--')) fd.append('subcategory', subText);
                }
                if (selectedLang) {
                    fd.append('course_language_id', selectedLang);
                    const langText = langSelect?.options?.[langSelect.selectedIndex]?.text?.trim();
                    if (langText && !langText.startsWith('--')) fd.append('language', langText);
                }
                if (diffSelect?.value) fd.append('difficulty', diffSelect.value);

                const origHtml = createBtn.innerHTML;
                createBtn.disabled = true;
                createBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Creating Course...';
                previewEl.innerHTML = '<div class="text-muted small"><i class="fa-solid fa-spinner fa-spin me-1"></i>Building complete course, modules, lessons, quizzes, assignments, and FAQs...</div>';

                try {
                    const res = await fetch(window.courseBuilderRoutes.aiCreate, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': window.courseBuilderRoutes.csrf, 'Accept': 'application/json' },
                        body: fd
                    });
                    const rawText = await res.text();
                    let data = {};
                    try { data = rawText ? JSON.parse(rawText) : {}; } catch (err) { throw new Error(`HTTP ${res.status}`); }
                    if (!res.ok || !data.success) {
                        const errList = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                        const msg = data.message || errList || `Could not create course (HTTP ${res.status}).`;
                        previewEl.innerHTML = `<div class="alert alert-danger py-2 px-3 small mb-0"><i class="fa-solid fa-triangle-exclamation me-1"></i>${msg}</div>`;
                        return;
                    }

                    previewEl.innerHTML = `
                        <div class="alert alert-success small mb-0">
                            <strong>Created "${data.title}"!</strong>
                            (${data.stats?.topics || 0} modules, ${data.stats?.lessons || 0} lessons, ${data.stats?.quizzes || 0} quizzes, ${data.stats?.assignments || 0} assignments).
                            Redirecting to Course Builder...
                        </div>`;
                    if (data.edit_url) {
                        window.location.href = data.edit_url;
                    }
                } catch (e) {
                    previewEl.innerHTML = `<div class="text-danger small">Error creating course: ${e.message || 'Request failed'}</div>`;
                } finally {
                    createBtn.disabled = false;
                    createBtn.innerHTML = origHtml;
                }
            }

            function applyAiCourseDraft() {
                if (!lastAiCourseDraft) return;
                const d = lastAiCourseDraft;
                const titleInput = document.querySelector('input[name="title"]');
                if (titleInput && d.title) titleInput.value = d.title;
                const diffSelect = document.querySelector('select[name="difficulty"]');
                if (diffSelect && d.difficulty) diffSelect.value = d.difficulty;
                const durationInput = document.querySelector('input[name="duration_label"]');
                if (durationInput && d.duration_label) durationInput.value = d.duration_label;
                if (window.quillEditor && d.description) window.quillEditor.root.innerHTML = d.description;
                const descArea = document.querySelector('textarea[name="description"]');
                if (descArea && d.description) descArea.value = d.description;
                const reqArea = document.querySelector('textarea[name="requirements"]');
                if (reqArea && Array.isArray(d.requirements)) reqArea.value = d.requirements.join('\n');
                const objArea = document.querySelector('textarea[name="objectives"]');
                if (objArea && Array.isArray(d.outcomes)) objArea.value = d.outcomes.join('\n');
                if (document.getElementById('seo_title_input') && d.seo_title) document.getElementById('seo_title_input').value = d.seo_title;
                if (document.getElementById('seo_description_input') && d.seo_description) document.getElementById('seo_description_input').value = d.seo_description;
                if (document.getElementById('seo_tags_input') && d.seo_tags) document.getElementById('seo_tags_input').value = d.seo_tags;
                if (document.getElementById('course_tags_input') && d.seo_tags) document.getElementById('course_tags_input').value = d.seo_tags;
                if (Array.isArray(d.faqs) && typeof addFaqRow === 'function') {
                    d.faqs.forEach(f => {
                        if (f && (f.question || f.answer)) addFaqRow(f.question || '', f.answer || '');
                    });
                }
                if (Array.isArray(d.topics) && typeof topics !== 'undefined') {
                    let aiClientSeq = Date.now() * 10;
                    const nextAiClientId = () => ++aiClientSeq;
                    d.topics.forEach((t, tIdx) => {
                        const topicObj = {
                            id: nextAiClientId(),
                            title: t.title || 'Module',
                            description: t.description || '',
                            lessons: (t.lessons || []).map((l) => ({
                                id: nextAiClientId(),
                                type: 'lesson',
                                lessonType: l.lesson_type || 'rich_page',
                                title: l.title || 'Lesson',
                                description: l.description || '',
                                contentText: l.content_text || l.description || '',
                                interactiveConfig: l.interactive_config || null,
                                videoType: l.lesson_type === 'interactive' ? 'interactive' : (l.lesson_type || 'rich_page'),
                                videoUrl: '',
                                videoFile: null,
                                videoPath: null,
                                storageDisk: 'rustfs_media',
                                hlsStatus: null,
                                completionRule: l.lesson_type === 'interactive' ? 'min_score' : 'view',
                                xpPoints: 15,
                                duration: parseInt(l.duration_minutes || 10, 10) || 10,
                                isPreview: !!l.is_preview
                            })),
                            completionRule: 'all_items',
                            unlockRule: tIdx > 0 && t.unlock_after_previous ? { type: 'previous_topic', min_score: parseInt(t.unlock_min_score || 0, 10) || 0 } : null,
                            xpPoints: parseInt(t.xp_points || 20, 10) || 20,
                            quizzes: (t.quizzes || []).map((q) => ({
                                id: nextAiClientId(),
                                type: 'quiz',
                                title: q.title || 'Module Quiz',
                                description: q.description || '',
                                passingScore: q.passing_score || 70,
                                timeLimit: q.time_limit || 15,
                                shuffleQuestions: true,
                                maxAttempts: 3,
                                completionRule: 'pass_grade',
                                xpPoints: 25,
                                questions: (q.questions || []).map((qq) => ({
                                    id: nextAiClientId(),
                                    question: qq.question || '',
                                    type: qq.type || 'multiple-choice',
                                    options: Array.isArray(qq.options) ? qq.options : [],
                                    correctAnswer: Math.max(0, parseInt(qq.correct_answer ?? 0, 10) || 0),
                                    correctAnswerText: qq.correct_answer_text || '',
                                    explanation: qq.explanation || '',
                                    marks: qq.marks || 1
                                }))
                            })),
                            assignments: (t.assignments || []).map((a) => ({
                                id: nextAiClientId(),
                                type: 'assignment',
                                title: a.title || 'Module Assignment',
                                description: a.description || '',
                                instructions: a.instructions || '',
                                rubric: Array.isArray(a.rubric) ? a.rubric : [],
                                maxScore: a.max_score || 100,
                                completionRule: 'submit',
                                xpPoints: 30,
                                attachments: []
                            }))
                        };
                        if (typeof initialiseTopicItemsFromChildren === 'function') {
                            initialiseTopicItemsFromChildren(topicObj);
                        }
                        topics.push(topicObj);
                    });
                    if (typeof renderTopics === 'function') renderTopics();
                    else if (typeof renderCurriculum === 'function') renderCurriculum();
                }
                const prevEl = document.getElementById('aiCoursePreview');
                if (prevEl) {
                    prevEl.innerHTML = '<div class="alert alert-success py-2 small mb-0"><i class="fa-solid fa-check-circle me-1"></i>Draft applied to Stage 1 Basics, Stage 2 Curriculum, and Stage 3 Additional Settings!</div>';
                }
            }

            async function runAiFillAdditionalSettings() {
                const btn = document.getElementById('btnAiFillAdditional');
                const statusEl = document.getElementById('aiAdditionalStatus');
                const title = document.getElementById('course-title')?.value.trim() || 'University Course';
                const moduleNames = (typeof topics !== 'undefined' && Array.isArray(topics))
                    ? topics.map(t => t.title).filter(Boolean).join(', ')
                    : '';
                const prompt = moduleNames ? `${title} (Modules: ${moduleNames})` : title;
                const orig = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Generating SEO, FAQs & Objectives...';
                if (statusEl) statusEl.innerHTML = '';

                try {
                    const catSel = document.getElementById('course_category_id');
                    const langSel = document.getElementById('course_language_id');
                    const diffSel = document.querySelector('select[name="difficulty"]');
                    const res = await fetch(window.courseBuilderRoutes.aiStudio, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.courseBuilderRoutes.csrf },
                        body: JSON.stringify({
                            mode: 'additional_bundle',
                            prompt: prompt,
                            course_title: title,
                            category: catSel?.value ? catSel.selectedOptions[0].text.trim() : '',
                            language: langSel?.value ? langSel.selectedOptions[0].text.trim() : '',
                            difficulty: diffSel?.value || 'intermediate'
                        })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success || !data.data) throw new Error(data.message || 'AI suggestion failed');
                    const d = data.data;
                    if (document.getElementById('course_tags_input') && d.tags) document.getElementById('course_tags_input').value = d.tags;
                    if (document.getElementById('seo_title_input') && d.seo_title) document.getElementById('seo_title_input').value = d.seo_title;
                    if (document.getElementById('seo_tags_input') && d.seo_tags) document.getElementById('seo_tags_input').value = d.seo_tags;
                    if (document.getElementById('seo_description_input') && d.seo_description) document.getElementById('seo_description_input').value = d.seo_description;
                    const reqArea = document.querySelector('textarea[name="requirements"]');
                    if (reqArea && Array.isArray(d.requirements)) reqArea.value = d.requirements.join('\n');
                    const objArea = document.querySelector('textarea[name="objectives"]');
                    if (objArea && Array.isArray(d.objectives)) objArea.value = d.objectives.join('\n');
                    if (Array.isArray(d.faqs) && typeof addFaqRow === 'function') {
                        const existingRows = document.querySelectorAll('.faq-row').length;
                        if (existingRows === 0) {
                            d.faqs.forEach(f => { if (f && (f.question || f.answer)) addFaqRow(f.question || '', f.answer || ''); });
                        }
                    }
                    if (statusEl) statusEl.innerHTML = '<div class="alert alert-success py-2 small mb-0"><i class="fa-solid fa-sparkles me-1"></i>Additional settings, SEO metadata, objectives, requirements, and FAQs auto-filled!</div>';
                } catch (e) {
                    if (statusEl) statusEl.innerHTML = `<div class="alert alert-danger py-2 small mb-0">${e.message || 'Could not auto-fill additional settings.'}</div>`;
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = orig;
                }
            }
        </script>

        <!-- Native Modal 1: Rich Content + Table + Media Vault Lesson Editor -->
        <div class="modal fade" id="richLessonModal" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header py-2 bg-light">
                        <h5 class="modal-title h6"><i class="fa-solid fa-file-lines text-primary me-1"></i>Sub-Topic Rich Content Editor</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" onclick="closeBuilderModal('richLessonModal')"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="richLessonTopicId">
                        <input type="hidden" id="richLessonItemId">
                        <div class="mb-2">
                            <label class="small font-weight-bold mb-1">Lesson Title</label>
                            <input type="text" id="richLessonTitleInput" class="form-control form-control-sm">
                        </div>
                        <div class="d-flex flex-wrap gap-1 p-2 border rounded-top bg-light">
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="document.execCommand('bold')"><i class="fa-solid fa-bold"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="document.execCommand('italic')"><i class="fa-solid fa-italic"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="document.execCommand('underline')"><i class="fa-solid fa-underline"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="document.execCommand('insertUnorderedList')"><i class="fa-solid fa-list-ul"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="document.execCommand('insertOrderedList')"><i class="fa-solid fa-list-ol"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="document.execCommand('formatBlock', false, 'h3')">H3</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="document.execCommand('formatBlock', false, 'pre')"><i class="fa-solid fa-code"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="insertHtmlTablePrompt(null)"><i class="fa-solid fa-table me-1"></i>Table</button>
                            <button type="button" class="btn btn-sm btn-outline-info py-0 px-2" onclick="triggerEditorVaultUpload(null, document.getElementById('richLessonHtmlEditor'))"><i class="fa-solid fa-cloud-arrow-up me-1"></i>Media / Audio / File</button>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 ms-auto" onclick="draftRichLessonWithAi()"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>Draft Content with AI</button>
                        </div>
                        <div id="richLessonHtmlEditor" contenteditable="true" class="border border-top-0 rounded-bottom p-3 bg-white" style="min-height: 260px; max-height: 440px; overflow-y: auto;"></div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-secondary" onclick="closeBuilderModal('richLessonModal')">Cancel</button>
                        <button type="button" class="btn btn-sm btn-primary" onclick="saveRichLessonModal()"><i class="fa-solid fa-save me-1"></i>Save Lesson Content</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Native Modal 2: Interactive H5P & Collaborative Workspace Builder -->
        <div class="modal fade" id="interactiveActivityModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header py-2 bg-light">
                        <h5 class="modal-title h6"><i class="fa-solid fa-puzzle-piece text-primary me-1"></i>Interactive Activity &amp; Workspace Builder</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" onclick="closeBuilderModal('interactiveActivityModal')"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="interTopicId">
                        <input type="hidden" id="interItemId">
                        <div class="row g-2 mb-2">
                            <div class="col-md-7">
                                <label class="small font-weight-bold mb-1">Activity Title</label>
                                <input type="text" id="interTitleInput" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-5">
                                <label class="small font-weight-bold mb-1">Activity Format</label>
                                <select id="interActivityType" class="form-select form-control form-control-sm" onchange="renderInteractiveBuilderFields()">
                                    <option value="flashcards">Flashcards Deck (H5P Style)</option>
                                    <option value="drag_drop">Drag &amp; Drop Matching</option>
                                    <option value="interactive_video">Interactive Video Checkpoints</option>
                                    <option value="branching">Branching Scenario</option>
                                    <option value="table">Collaborative Data Table</option>
                                    <option value="board">Sticky-Note Idea Board</option>
                                    <option value="checklist">Student Visual Checklist</option>
                                    <option value="forum">Class Q&amp;A Discussion Thread</option>
                                </select>
                            </div>
                        </div>
                        <div id="interBuilderFields" class="mt-2"></div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-secondary" onclick="closeBuilderModal('interactiveActivityModal')">Cancel</button>
                        <button type="button" class="btn btn-sm btn-primary" onclick="saveInteractiveActivityModal()"><i class="fa-solid fa-check me-1"></i>Save Activity</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Native Modal 3: Rules, Completion Tracking & Conditional Learning Paths -->
        <div class="modal fade" id="rulesCompletionModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header py-2 bg-light">
                        <h5 class="modal-title h6"><i class="fa-solid fa-sliders text-primary me-1"></i>Rules, Completion &amp; Learning Path</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" onclick="closeBuilderModal('rulesCompletionModal')"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="ruleTargetScope">
                        <input type="hidden" id="ruleTopicId">
                        <input type="hidden" id="ruleItemId">
                        <input type="hidden" id="ruleItemType">
                        <div class="mb-2">
                            <label class="small font-weight-bold mb-1">Completion Tracking Rule</label>
                            <select id="ruleCompletionSelect" class="form-select form-control form-control-sm"></select>
                        </div>
                        <div id="ruleConditionalBlock" class="mb-2 border rounded p-2 bg-light">
                            <label class="small font-weight-bold mb-1">Conditional Access (Prerequisite Lock)</label>
                            <select id="ruleUnlockType" class="form-select form-control form-control-sm mb-2">
                                <option value="">No Lock — Available Immediately</option>
                                <option value="previous_topic">Unlock after completing previous Module</option>
                                <option value="min_quiz_score">Unlock only after minimum Quiz Score %</option>
                            </select>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Minimum Score %</span>
                                <input type="number" id="ruleUnlockMinScore" class="form-control" min="0" max="100" value="70">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="small font-weight-bold mb-1">Gamification XP Awarded on Completion</label>
                            <input type="number" id="ruleXpPoints" class="form-control form-control-sm" min="0" max="10000" value="20">
                        </div>
                        <div class="small text-muted">
                            <i class="fa-solid fa-certificate text-warning me-1"></i> Completing 100% of required modules &amp; assessments automatically clears the learner for their verifiable PDF certificate.
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-secondary" onclick="closeBuilderModal('rulesCompletionModal')">Cancel</button>
                        <button type="button" class="btn btn-sm btn-primary" onclick="saveRulesCompletionModal()"><i class="fa-solid fa-check me-1"></i>Apply Rules</button>
                    </div>
                </div>
            </div>
        </div>
    @endpush
    @push('scripts')
    <script>
        (function () {
            var modeEl = document.getElementById('delivery_mode');
            var campusBox = document.getElementById('campusDeliveryFields');
            if (modeEl && campusBox) {
                modeEl.addEventListener('change', function () {
                    campusBox.style.display = (this.value === 'face_to_face' || this.value === 'hybrid') ? 'block' : 'none';
                });
            }
        })();
    </script>
    @endpush
@endsection