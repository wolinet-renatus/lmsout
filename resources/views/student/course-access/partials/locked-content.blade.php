<div class="card border-0 shadow-sm p-4 p-md-5 text-center" style="border-radius: 16px; background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%); border: 1px solid #e2e8f0 !important;">
    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
         style="width: 68px; height: 68px; background: rgba(1, 59, 166, 0.08); color: #013BA6; font-size: 1.75rem;">
        <i class="fas {{ ($lockReason ?? 'paid_topic') === 'drip' ? 'fa-clock' : 'fa-lock' }}"></i>
    </div>

    @if (($lockReason ?? 'paid_topic') === 'drip')
        <span class="badge bg-warning text-dark mx-auto mb-2 px-3 py-1" style="font-size: 11px;">SCHEDULED DRIP RELEASE</span>
        <h3 class="fw-bold text-dark mb-2">{{ $lesson->title ?? 'Scheduled Lesson' }}</h3>
        <p class="text-muted mb-3" style="max-width: 520px; margin: 0 auto;">
            This lesson is scheduled to unlock automatically
            @if (!empty($unlockAt))
                on <strong>{{ $unlockAt->format('M d, Y \a\t H:i') }}</strong> ({{ $unlockAt->diffForHumans() }}).
            @else
                shortly according to the course drip schedule.
            @endif
        </p>
    @else
        <span class="badge bg-primary mx-auto mb-2 px-3 py-1" style="font-size: 11px; background: #013BA6 !important;">PAID MODULE</span>
        <h3 class="fw-bold text-dark mb-2">{{ $topic->title ?? ($lesson->title ?? 'Locked Module') }}</h3>
        <p class="text-muted mb-4" style="max-width: 540px; margin: 0 auto;">
            This lesson belongs to a paid module. Unlock just this module or upgrade to the full course to access all lessons, quizzes, and certificates.
        </p>

        <div class="d-flex flex-wrap justify-content-center gap-3 mb-2">
            @if (!empty($topic) && !$topic->is_free && (float) $topic->price > 0)
                <a href="{{ route('courses.checkout', ['id' => $course->id, 'topic_id' => $topic->id]) }}"
                   class="btn btn-primary px-4 py-2 fw-semibold" style="background: #013BA6; border-color: #013BA6; border-radius: 10px;">
                    <i class="fas fa-unlock me-1"></i>
                    Unlock This Module ({{ currency_format((float) $topic->price) }})
                </a>
            @endif

            @if ($course->pricing_model === 'paid' && (float) ($course->sale_price ?: $course->regular_price) > 0)
                <a href="{{ route('courses.checkout', ['id' => $course->id]) }}"
                   class="btn btn-outline-primary px-4 py-2 fw-semibold" style="border-radius: 10px;">
                    <i class="fas fa-graduation-cap me-1"></i>
                    Unlock Full Course ({{ currency_format((float) ($course->sale_price && (float) $course->sale_price > 0 ? $course->sale_price : $course->regular_price)) }})
                </a>
            @endif
        </div>
    @endif
</div>
