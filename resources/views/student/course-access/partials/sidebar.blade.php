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
                <div class="chapter-header-left">
                    <i class="fas fa-chevron-down chapter-toggle-icon"></i>
                    <span class="chapter-number">Module {{ $topicData['index'] + 1 }}</span>
                    <span class="chapter-title">{{ $topicData['topic']->title }}</span>
                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                        @if ($isPaidMod && ! $hasModAccess)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10px; font-weight: 700;">
                                <i class="fas fa-lock me-1"></i>Paid &bull; {{ currency_format($modPrice) }}
                            </span>
                        @elseif ($isPaidMod && $hasModAccess)
                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px; font-weight: 700;">
                                <i class="fas fa-check-circle me-1"></i>Unlocked
                            </span>
                        @else
                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px; font-weight: 700;">
                                Free Module
                            </span>
                        @endif
                        @if (! empty($topicData['is_drip_locked']) && ! empty($topicData['drip_unlock_at']))
                            <span class="badge bg-warning-subtle text-dark" style="font-size: 10px;">
                                <i class="fas fa-clock me-1"></i>Unlocks {{ $topicData['drip_unlock_at']->format('M d') }}
                            </span>
                        @endif
                    </div>
                </div>
                <span class="chapter-progress">{{ $topicData['progress']['completed_items'] }}/{{ $topicData['progress']['total_items'] }}</span>
            </div>
            <div class="chapter-content">
                @if ($isPaidMod && ! $hasModAccess)
                    <div class="px-3 py-2 border-bottom d-flex align-items-center justify-content-between gap-2" style="background: #f0f6ff;">
                        <span class="small text-primary fw-semibold" style="font-size: 11px;">
                            <i class="fas fa-lock-open me-1"></i>Pay-Per-Module
                        </span>
                        <a href="{{ $modCheckoutUrl }}" class="btn btn-primary btn-sm py-0 px-2 fw-semibold" style="font-size: 11px; line-height: 22px;">
                            Unlock ({{ currency_format($modPrice) }})
                        </a>
                    </div>
                @endif
                @foreach ($topicData['items'] as $item)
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
                            <div class="d-flex align-items-center gap-2">
                                @if ($item['duration_formatted'])
                                    <span class="curriculum-item-duration">{{ $item['duration_formatted'] }}</span>
                                @endif
                                @if (! empty($item['is_free_preview']) && $isPaidMod && ! $hasModAccess)
                                    <span class="badge bg-success-subtle text-success" style="font-size: 9.5px; padding: 2px 6px;">Free Preview</span>
                                @endif
                            </div>
                        </div>
                        <div class="curriculum-item-status">
                            @if ($item['is_completed'])
                                <i class="fas fa-check-circle status-completed"></i>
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
    @keyframes liveDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(0.8); }
    }
</style>
