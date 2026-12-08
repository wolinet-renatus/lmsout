<div class="quiz-content">
    <div class="mhq-courses-details-area">
        <div class="mhq-courses-details-wrapper">
            <div class="mhq-left-content">
                <!-- Quiz Header Section -->
                <div class="quiz-header-section mb-4">
                    <div class="quiz-header-content">
                        <h2 class="quiz-header-title">{{ $quiz->title }}</h2>
                        @if ($quiz->description)
                            <p class="quiz-header-description">{!! strip_tags($quiz->description) !!}</p>
                        @endif
                    </div>
                    <div class="quiz-header-decoration-1"></div>
                    <div class="quiz-header-decoration-2"></div>
                </div>

                <!-- Quiz Info Cards -->
                <div class="quiz-info-cards mb-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="quiz-info-card">
                                <div class="quiz-info-icon-wrapper">
                                    <i class="fas fa-trophy quiz-info-icon"></i>
                                </div>
                                <h6 class="quiz-info-label">{{ __('student.passing_score') }}</h6>
                                <h3 class="quiz-info-value">{{ $quiz->passing_score }}%</h3>
                            </div>
                        </div>
                        @if ($quiz->time_limit)
                            <div class="col-md-4">
                                <div class="quiz-info-card theme-border timer-card">
                                    <div class="quiz-info-icon-wrapper theme-bg">
                                        <i class="fas fa-clock quiz-info-icon theme-color"></i>
                                    </div>
                                    <h6 class="quiz-info-label">{{ __('student.time_limit') }}</h6>
                                    <h3 class="quiz-info-value">
                                        {{ str_pad($quiz->time_limit, 2, '0', STR_PAD_LEFT) }}:00</h3>
                                </div>
                            </div>
                        @endif
                        <div class="col-md-4">
                            <div class="quiz-info-card">
                                <div class="quiz-info-icon-wrapper">
                                    <i class="fas fa-question-circle quiz-info-icon"></i>
                                </div>
                                <h6 class="quiz-info-label">{{ __('student.total_questions') }}</h6>
                                <h3 class="quiz-info-value">{{ $quiz->questions->count() }}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Previous Attempt Alert -->
                @if ($previousAttempt)
                    <div class="previous-attempt-alert mb-4">
                        <div class="previous-attempt-content">
                            <div class="previous-attempt-info">
                                <h5 class="previous-attempt-title">
                                    <i class="fas fa-history previous-attempt-title-icon"></i> {{ __('student.previous_attempt') }}
                                </h5>
                                <div class="previous-attempt-details">
                                    <div>
                                        <strong class="previous-attempt-score-label">{{ __('student.score_label') }}</strong>
                                        <span class="previous-attempt-score-value">{{ $previousAttempt->score }}%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="previous-attempt-actions">
                                <button class="theme-btn view-results-btn" data-attempt-id="{{ $previousAttempt->id }}">
                                    {{ __('student.view_results') }} <i class="fas fa-eye"></i>
                                </button>
                                <div class="previous-attempt-badge">
                                    @if ($previousAttempt->passed)
                                        <span class="badge badge-passed">
                                            <i class="fas fa-check-circle me-2"></i>{{ __('student.passed') }}
                                        </span>
                                    @else
                                        <span class="badge badge-failed">
                                            <i class="fas fa-times-circle me-2"></i>{{ __('student.failed') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif


                <form id="quiz-form" data-quiz-id="{{ $quiz->id }}" data-course-id="{{ $quiz->topic->course_id }}"
                      data-save-answer-url="{{ route('student.courses.quiz.save_answer', ['courseId' => $quiz->topic->course_id, 'quizId' => $quiz->id]) }}">
                    <input type="hidden" name="time_taken" id="time-taken" value="0">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted small"><i class="fas fa-shield-alt me-1 text-primary"></i> Answers auto-save automatically while you work.</span>
                        <span id="quiz-autosave-status" class="badge bg-light text-muted border" style="font-size:11px;">Ready</span>
                    </div>

                    <!-- Questions -->
                    <div class="questions-container">
                        @foreach ($quiz->questions as $index => $question)
                            @php
                                $qType = str_replace('_', '-', strtolower((string) ($question->type ?? 'multiple-choice')));
                                $prevAns = isset($savedAnswers) ? ($savedAnswers[$question->id] ?? null) : null;
                            @endphp
                            <div class="question-card mb-4">
                                <!-- Question Number Badge -->
                                <div class="question-number-badge">
                                    {{ $index + 1 }}
                                </div>

                                <!-- Question Header -->
                                <div class="question-header">
                                    <h4 class="question-title">
                                        {{ $question->question }}
                                    </h4>
                                    <span class="badge question-type-badge {{ $qType === 'true-false' ? 'theme-2' : 'theme' }}">
                                        {{ ucwords(str_replace('-', ' ', $qType)) }}
                                    </span>
                                </div>

                                <input type="hidden" name="answers[{{ $question->id }}][question_id]" value="{{ $question->id }}">

                                @if ($qType === 'short-answer')
                                    <div class="mt-2">
                                        <input type="text"
                                               name="answers[{{ $question->id }}][answer_text]"
                                               value="{{ $prevAns?->answer_text ?? '' }}"
                                               class="form-control quiz-autosave-field"
                                               data-question-id="{{ $question->id }}"
                                               placeholder="Type your short answer...">
                                    </div>
                                @elseif ($qType === 'essay')
                                    <div class="mt-2">
                                        <textarea name="answers[{{ $question->id }}][answer_text]"
                                                  rows="4"
                                                  class="form-control quiz-autosave-field"
                                                  data-question-id="{{ $question->id }}"
                                                  placeholder="Write your detailed response...">{{ $prevAns?->answer_text ?? '' }}</textarea>
                                    </div>
                                @elseif ($qType === 'matching')
                                    @php
                                        $pairs = is_array($question->options) ? $question->options : [];
                                        $rightPool = collect($pairs)->map(fn ($p) => is_array($p) ? ($p['match'] ?? $p['right'] ?? '') : '')->filter()->shuffle()->values();
                                        $savedPairs = json_decode((string) ($prevAns?->answer_text ?? '{}'), true) ?: [];
                                    @endphp
                                    <input type="hidden" name="answers[{{ $question->id }}][answer_text]" id="matching-json-{{ $question->id }}" value="{{ $prevAns?->answer_text ?? '{}' }}">
                                    <div class="d-grid gap-2 mt-2">
                                        @foreach ($pairs as $pIdx => $pair)
                                            @php $leftLabel = is_array($pair) ? ($pair['prompt'] ?? $pair['left'] ?? '') : (string) $pair; @endphp
                                            <div class="row g-2 align-items-center">
                                                <div class="col-md-6 fw-semibold small">{{ $leftLabel }}</div>
                                                <div class="col-md-6">
                                                    <select class="form-select form-select-sm quiz-matching-select"
                                                            data-question-id="{{ $question->id }}"
                                                            data-pair-index="{{ $pIdx }}">
                                                        <option value="">-- Select match --</option>
                                                        @foreach ($rightPool as $rOpt)
                                                            <option value="{{ $rOpt }}" @selected(($savedPairs[$pIdx] ?? '') === $rOpt)>{{ $rOpt }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <!-- Multiple Choice / True-False Options -->
                                    <div class="options-container">
                                        @foreach ($question->options as $optionIndex => $option)
                                            <div class="quiz-option-item">
                                                <input type="radio" name="answers[{{ $question->id }}][selected_answer]"
                                                    value="{{ $optionIndex }}"
                                                    id="question-{{ $question->id }}-option-{{ $optionIndex }}"
                                                    class="quiz-radio-input quiz-autosave-radio"
                                                    data-question-id="{{ $question->id }}"
                                                    @checked($prevAns && $prevAns->selected_answer === $optionIndex)>
                                                <label for="question-{{ $question->id }}-option-{{ $optionIndex }}"
                                                    class="quiz-option-label">
                                                    <span class="quiz-option-radio">
                                                        <span class="quiz-option-radio-dot"></span>
                                                    </span>
                                                    <span class="quiz-option-text">{{ $option }}</span>
                                                    <span class="quiz-option-check">
                                                        <i class="fas fa-check-circle"></i>
                                                    </span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Submit Button -->
                    <div class="quiz-submit-section">
                        <button type="submit" class="theme-btn quiz-submit-btn">
                            <i class="fas fa-paper-plane"></i> {{ __('student.submit_quiz') }}
                        </button>
                        <p class="quiz-submit-info">
                            <i class="fas fa-info-circle me-2"></i>{{ __('student.review_before_submit') }}
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if ($quiz->time_limit)
        <!-- Floating Timer -->
        <div id="quiz-timer" class="floating-quiz-timer" data-time-limit="{{ $quiz->time_limit }}">
            <div class="floating-timer-content">
                <i class="fas fa-clock floating-timer-icon"></i>
                <span class="floating-timer-text">{{ str_pad($quiz->time_limit, 2, '0', STR_PAD_LEFT) }}:00</span>
            </div>
        </div>
    @endif
    <script>
        (function () {
            const form = document.getElementById('quiz-form');
            const badge = document.getElementById('quiz-autosave-status');
            if (!form) return;
            const saveUrl = form.dataset.saveAnswerUrl;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

            async function persistAnswer(questionId, selectedAnswer, answerText) {
                if (!saveUrl || !questionId) return;
                if (badge) { badge.textContent = 'Saving...'; badge.className = 'badge bg-warning text-dark'; }
                try {
                    const res = await fetch(saveUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ question_id: questionId, selected_answer: selectedAnswer, answer_text: answerText })
                    });
                    if (res.ok && badge) {
                        badge.textContent = 'Saved';
                        badge.className = 'badge bg-success-subtle text-success border border-success';
                    }
                } catch (e) {}
            }

            form.querySelectorAll('.quiz-autosave-radio').forEach(r => {
                r.addEventListener('change', () => persistAnswer(r.dataset.questionId, parseInt(r.value, 10), null));
            });
            let timer;
            form.querySelectorAll('.quiz-autosave-field').forEach(f => {
                f.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(() => persistAnswer(f.dataset.questionId, null, f.value), 500);
                });
            });
            form.querySelectorAll('.quiz-matching-select').forEach(sel => {
                sel.addEventListener('change', () => {
                    const qid = sel.dataset.questionId;
                    const hidden = document.getElementById('matching-json-' + qid);
                    const state = {};
                    form.querySelectorAll(`.quiz-matching-select[data-question-id="${qid}"]`).forEach(s => {
                        state[s.dataset.pairIndex] = s.value;
                    });
                    const jsonStr = JSON.stringify(state);
                    if (hidden) hidden.value = jsonStr;
                    persistAnswer(qid, null, jsonStr);
                });
            });
        })();
    </script>
</div>
