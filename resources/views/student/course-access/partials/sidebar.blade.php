<!-- Search Bar -->
<div class="sidebar-search">
    <div class="search-input-wrapper">
        <input type="text" id="search-input" class="search-input" placeholder="{{ __('student.search_course_content') }}">
        <button type="button" class="search-icon-btn">
            <i class="fas fa-search"></i>
        </button>
    </div>
    <div id="search-results" class="search-results" style="display: none;"></div>
</div>

@php
    $lockedPaidTopics = collect($topicsData)->filter(fn ($td) => ! empty($td['is_paid']) && empty($td['has_access']));
    $lockedPaidCount = $lockedPaidTopics->count();
    $effectiveCoursePrice = ($course->sale_price !== null && (float) $course->sale_price > 0)
        ? (float) $course->sale_price
        : (float) ($course->regular_price ?? 0);
    if ($effectiveCoursePrice <= 0 && $lockedPaidCount > 0) {
        $effectiveCoursePrice = (float) $lockedPaidTopics->sum('price');
    }
@endphp

@if ($lockedPaidCount > 0)
    <div class="px-3 pb-3">
        <div class="sclms-unlock-banner">
            <div class="sclms-unlock-banner__head">
                <i class="fas fa-lock"></i>
                <span>{{ $lockedPaidCount }} {{ $lockedPaidCount === 1 ? 'locked module' : 'locked modules' }}</span>
            </div>
            <p class="sclms-unlock-banner__sub">
                Watch free modules or unlock a single module / full course.
            </p>
            @if ($effectiveCoursePrice > 0)
                <a href="{{ route('courses.checkout', ['id' => $course->id]) }}" class="sclms-unlock-banner__btn">
                    <i class="fas fa-bolt"></i>
                    <span>Full Course ({{ currency_format($effectiveCoursePrice) }})</span>
                </a>
            @endif
        </div>
    </div>
@endif

<!-- Course Curriculum -->
<div class="course-curriculum">
    @foreach ($topicsData as $topicData)
        @php
            $isPaidMod = (bool) ($topicData['is_paid'] ?? false);
            $hasModAccess = (bool) ($topicData['has_access'] ?? true);
            $modPrice = (float) ($topicData['price'] ?? 0);
            $modCheckoutUrl = $topicData['checkout_url'] ?? route('courses.checkout', ['id' => $course->id, 'topic_id' => $topicData['topic']->id]);
        @endphp
        <div class="chapter-section">
            <div class="chapter-header" data-chapter="{{ $topicData['index'] + 1 }}">
                <div class="chapter-header-left" style="min-width: 0; flex: 1;">
                    <i class="fas fa-chevron-down chapter-toggle-icon"></i>
                    <span class="chapter-number">Module {{ $topicData['index'] + 1 }}</span>
                    <span class="chapter-title text-truncate">{{ $topicData['topic']->title }}</span>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-1">
                    @if ($isPaidMod && ! $hasModAccess)
                        <a href="{{ $modCheckoutUrl }}"
                           onclick="event.stopPropagation();"
                           class="sclms-mod-price-pill"
                           title="Pay for this module only">
                            <i class="fas fa-lock"></i>
                            <span>{{ currency_format($modPrice) }}</span>
                        </a>
                    @elseif ($isPaidMod && $hasModAccess)
                        <span class="sclms-mod-free-pill">Unlocked</span>
                    @else
                        <span class="sclms-mod-free-pill">Free</span>
                    @endif
                    <span class="chapter-progress">{{ $topicData['progress']['completed_items'] }}/{{ $topicData['progress']['total_items'] }}</span>
                </div>
            </div>
            <div class="chapter-content">
                @if (! empty($topicData['is_drip_locked']) && ! empty($topicData['drip_unlock_at']))
                    <div class="px-3 py-1 border-bottom small text-warning-emphasis" style="background: #fffbeb; font-size: 11px;">
                        <i class="fas fa-clock me-1"></i>Scheduled release: {{ $topicData['drip_unlock_at']->format('M d, Y') }}
                    </div>
                @endif
                @foreach ($topicData['items'] as $item)
                    @php
                        $isPaidLockedItem = ! $item['is_accessible'] && (($item['lock_reason'] ?? '') === 'paid_topic');
                    @endphp
                    <div class="curriculum-item {{ $item['type'] }}-item {{ $item['is_active'] ? 'active' : '' }} {{ !$item['is_accessible'] ? 'locked' : '' }}"
                        data-item-id="{{ $item['id'] }}" data-item-type="{{ $item['type'] }}"
                        data-course-id="{{ $course->id }}"
                        data-accessible="{{ $item['is_accessible'] ? '1' : '0' }}"
                        data-lock-reason="{{ $item['lock_reason'] ?? '' }}"
                        data-checkout-url="{{ $item['checkout_url'] ?? $modCheckoutUrl }}">
                        <div class="curriculum-item-icon">
                            @if (!$item['is_accessible'])
                                <i class="fas fa-lock"></i>
                            @elseif($item['type'] === 'lesson' && ($item['is_live'] ?? false) && ($item['live_status'] ?? null) === 'live')
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px;">
                                    <span style="width: 10px; height: 10px; border-radius: 50%; background: #dc3545; animation: liveDot 1.5s infinite;"></span>
                                </span>
                            @elseif($item['type'] === 'lesson' && ($item['is_live'] ?? false))
                                <i class="fas fa-broadcast-tower" style="color: #228ddd; font-size: 12px;"></i>
                            @elseif($item['type'] === 'lesson')
                                <i class="fas fa-play"></i>
                            @elseif($item['type'] === 'quiz')
                                <i class="fas fa-comments"></i>
                            @else
                                <i class="fas fa-file-alt"></i>
                            @endif
                        </div>
                        <div class="curriculum-item-content">
                            <span class="curriculum-item-title">{{ $item['title'] }}</span>
                            @if ($isPaidLockedItem)
                                <span class="sclms-paid-item-tag">Paid module</span>
                            @elseif (! empty($item['is_free_preview']) && $isPaidMod && ! $hasModAccess)
                                <span class="sclms-preview-item-tag">Free Preview</span>
                            @endif
                            @if ($item['duration_formatted'])
                                <span class="curriculum-item-duration">{{ $item['duration_formatted'] }}</span>
                            @endif
                        </div>
                        <div class="curriculum-item-status">
                            @if ($item['is_completed'])
                                <i class="fas fa-check-circle status-completed"></i>
                            @elseif($isPaidLockedItem)
                                <i class="fas fa-lock" style="color: #d97706; font-size: 12px;"></i>
                            @elseif(!$item['is_accessible'])
                                <i class="fas fa-lock status-locked"></i>
                            @else
                                <div class="status-circle"></div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
<style>
    .sclms-unlock-banner {
        background: linear-gradient(135deg, var(--theme, #013BA6) 0%, var(--theme-2, #228DDD) 100%);
        border-radius: 12px;
        padding: 12px 13px;
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(1, 59, 166, 0.22);
    }
    .sclms-unlock-banner__head {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 4px;
    }
    .sclms-unlock-banner__head i {
        color: var(--theme-yellow, #F4ED2D);
        font-size: 11px;
    }
    .sclms-unlock-banner__sub {
        font-size: 11px;
        line-height: 1.4;
        color: rgba(255, 255, 255, 0.88);
        margin: 0 0 10px;
    }
    .sclms-unlock-banner__btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        background: var(--theme-yellow, #F4ED2D);
        color: #013BA6 !important;
        font-size: 11.5px;
        font-weight: 800;
        padding: 8px 10px;
        border-radius: 8px;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(1, 59, 166, 0.18);
        transition: filter 0.15s ease, transform 0.15s ease;
    }
    .sclms-unlock-banner__btn:hover {
        filter: brightness(1.04);
        transform: translateY(-1px);
    }
    .sclms-mod-price-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: var(--theme, #013BA6);
        color: #ffffff !important;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }
    .sclms-mod-price-pill:hover {
        background: var(--theme-2, #228DDD);
    }
    .sclms-mod-price-pill i {
        font-size: 9px;
        color: var(--theme-yellow, #F4ED2D);
    }
    .sclms-mod-free-pill {
        display: inline-flex;
        align-items: center;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .sclms-paid-item-tag {
        display: inline-block;
        background: #fef3c7;
        color: #92400e;
        font-size: 10px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 4px;
        margin-top: 3px;
        width: fit-content;
    }
    .sclms-preview-item-tag {
        display: inline-block;
        background: #ecfdf5;
        color: #047857;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 4px;
        margin-top: 3px;
        width: fit-content;
    }
    @keyframes liveDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(0.8); }
    }
</style>
