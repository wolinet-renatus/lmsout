@if($courses->count() > 0)
    @foreach($courses as $course)
        @php
            $ratingCount = (int) ($course->rating_count ?? ($course->relationLoaded('reviews') ? $course->reviews->count() : 0));
            $avgRating = $ratingCount > 0 ? (float) ($course->average_rating ?? $course->rating ?? 0.0) : 0.0;
            $roundedStars = (int) round($avgRating);
            $studentsCount = (int) ($course->students_count ?? 0);
            $lessonCount = (int) ($course->computed_lessons_count ?? $course->topics->sum(fn($t) => $t->lessons->count()));
            $durationMins = (int) ($course->computed_duration_minutes ?? 0);
            $hours = intdiv($durationMins, 60);
            $mins = $durationMins % 60;
            $durationText = $durationMins > 0
                ? trim(($hours > 0 ? $hours . 'h ' : '') . ($mins > 0 ? $mins . 'm' : ''))
                : 'Self-paced';

            $isFree = $course->pricing_model === 'free' || ((float) ($course->regular_price ?? 0) <= 0 && (float) ($course->sale_price ?? 0) <= 0);
            $hasDiscount = !$isFree && $course->sale_price !== null && (float) $course->sale_price > 0 && (float) $course->regular_price > (float) $course->sale_price;
            $discountPercent = $hasDiscount
                ? max(1, (int) round(((($course->regular_price - $course->sale_price) / $course->regular_price) * 100)))
                : 0;

            $instructorName = $course->instructor->name ?? __('frontend.unknown_instructor');
            $initials = collect(explode(' ', trim($instructorName)))
                ->filter()
                ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->take(2)
                ->implode('');

            $cardCourseUrl = route('courses.show', $course->id);
            $effectivePrice = $hasDiscount ? (float) $course->sale_price : (float) ($course->regular_price ?? 0);
            $isCompactCard = ($cardStyle ?? 'default') === 'compact-horizontal';
            $catBadgeColors = [
                'background:#0d9488;color:#fff;',
                'background:#0284c7;color:#fff;',
                'background:#d97706;color:#fff;',
                'background:#013ba6;color:#fff;',
                'background:#475569;color:#fff;',
                'background:#7c3aed;color:#fff;',
            ];
            $catColorStyle = $catBadgeColors[$loop->index % count($catBadgeColors)];
        @endphp
        @if($isCompactCard)
            <div class="{{ $colClass ?? 'col-lg-4 col-md-6 d-flex' }}">
                <article class="lmsout-hc-card position-relative">
                    <div class="lmsout-hc-card__top">
                        <div class="lmsout-hc-card__thumb">
                            <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}" loading="lazy">
                        </div>
                        <div class="lmsout-hc-card__content">
                            <div class="lmsout-hc-card__meta-top">
                                @if($course->category)
                                    <span class="lmsout-hc-card__badge" style="{{ $catColorStyle }}">{{ \Illuminate\Support\Str::limit($course->category, 20) }}</span>
                                @elseif($course->isFaceToFace())
                                    <span class="lmsout-hc-card__badge" style="background:#013ba6;color:#fff;">Face-to-Face</span>
                                @elseif($course->isHybrid())
                                    <span class="lmsout-hc-card__badge" style="background:#0284c7;color:#fff;">Hybrid</span>
                                @else
                                    <span class="lmsout-hc-card__badge" style="{{ $catColorStyle }}">Short Course</span>
                                @endif

                                @if($roundedStars > 0)
                                    <span class="lmsout-hc-card__stars" title="{{ number_format($avgRating, 1) }} out of 5">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="fa-solid fa-star {{ $i <= $roundedStars ? 'is-filled' : 'is-empty' }}"></i>
                                        @endfor
                                    </span>
                                @endif
                            </div>

                            <h3 class="lmsout-hc-card__title">
                                <a href="{{ $cardCourseUrl }}" class="stretched-link">{{ $course->title }}</a>
                            </h3>

                            <div class="lmsout-hc-card__info">
                                <i class="fa-regular fa-calendar"></i>
                                <span>{{ $course->duration_label ?: $durationText }}</span>
                                @if(!$isFree)
                                    <span class="lmsout-hc-card__dot">&bull;</span>
                                    <span>USD / TZS</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="lmsout-hc-card__footer">
                        <div class="lmsout-hc-card__price">
                            @if($isFree)
                                <strong class="is-free">{{ __('frontend.free') }}</strong>
                            @else
                                <strong>{{ $course->formatPrice($effectivePrice, 2, 'symbol', 'USD') }}</strong>
                                <span class="lmsout-hc-card__price-tzs">&middot; {{ $course->formatPrice($effectivePrice, 0, 'code', 'TZS') }}</span>
                            @endif
                        </div>

                        @if($course->requiresApplicantForm())
                            <a href="{{ route('courses.apply', $course->id) }}" class="lmsout-hc-card__cta position-relative" style="z-index: 3;">Apply Now</a>
                        @else
                            <a href="{{ $cardCourseUrl }}" class="lmsout-hc-card__cta position-relative" style="z-index: 3;">Enroll Now</a>
                        @endif
                    </div>
                </article>
            </div>
        @else
        <div class="{{ $colClass ?? 'col-xl-4 col-md-6' }}">
            <div class="lmsout-catalog-card position-relative" style="cursor: pointer;">
                {{-- Clean Thumbnail Only: Previews & Video Playback happen on Course Details page; Entire Card Clickable --}}
                <div class="lmsout-catalog-card__thumb">
                    <div class="lmsout-catalog-card__thumb-link">
                        <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}" loading="lazy">
                    </div>

                    <button type="button"
                            class="lmsout-card-share-icon"
                            style="z-index: 3;"
                            data-share-url="{{ $cardCourseUrl }}"
                            onclick="event.preventDefault(); event.stopPropagation(); if (navigator.clipboard) { navigator.clipboard.writeText(this.dataset.shareUrl); }"
                            title="Share"
                            aria-label="Share {{ $course->title }}">
                        <i class="fa-solid fa-share-nodes"></i>
                    </button>
                </div>

                <div class="lmsout-catalog-card__body">
                    <div class="lmsout-catalog-card__rating-row">
                        <div class="lmsout-catalog-card__stars">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-solid fa-star {{ $i <= $roundedStars ? 'is-filled' : 'is-empty' }}"></i>
                            @endfor
                            <span class="lmsout-catalog-card__rating-num">{{ number_format($avgRating, 1) }}</span>
                        </div>
                        <span class="lmsout-catalog-card__students">
                            {{ $studentsCount }} {{ $studentsCount === 1 ? 'student' : 'students' }}
                        </span>
                    </div>

                    @if($course->category || $course->isFaceToFace() || $course->isHybrid() || $course->is_live_course || $hasDiscount)
                        <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                            @if($course->category)
                                <span class="badge bg-light text-dark border" style="font-size:10px;font-weight:600;">{{ $course->category }}</span>
                            @endif
                            @if($course->isFaceToFace())
                                <span class="badge" style="background:#013BA6;color:#fff;font-size:10px;">Face-to-Face</span>
                            @elseif($course->isHybrid())
                                <span class="badge" style="background:#228DDD;color:#fff;font-size:10px;">Hybrid</span>
                            @endif
                            @if($course->is_live_course)
                                <span class="badge bg-danger" style="font-size:10px;">Live</span>
                            @endif
                            @if($hasDiscount)
                                <span class="badge bg-danger" style="font-size:10px;">-{{ $discountPercent }}%</span>
                            @endif
                        </div>
                    @endif

                    <h4 class="lmsout-catalog-card__title">
                        <a href="{{ $cardCourseUrl }}" class="stretched-link">{{ $course->title }}</a>
                    </h4>

                    <div class="lmsout-catalog-card__instructor">
                        <img src="{{ !empty($course->instructor?->avatar) ? $course->instructor->profile_photo_url : asset('assets/admin/img/avatar/avatar-1.png') }}"
                             alt="{{ $instructorName }}"
                             class="lmsout-catalog-card__avatar"
                             style="object-fit: cover;">
                        <span class="lmsout-catalog-card__instructor-name">{{ $instructorName }}</span>
                    </div>

                    <div class="lmsout-catalog-card__meta">
                        <span><i class="fa-regular fa-circle-play"></i> {{ $lessonCount }} {{ $lessonCount === 1 ? 'lesson' : 'lessons' }}</span>
                        <span><i class="fa-regular fa-clock"></i> {{ $course->duration_label ?: $durationText }}</span>
                        @if($course->requiresApplicantForm() && $course->defaultBranch)
                            <span><i class="fa-solid fa-location-dot"></i> {{ $course->defaultBranch->name }}</span>
                        @else
                            <span><i class="fa-solid fa-signal"></i> {{ ucfirst($course->difficulty ?? 'Beginner') }}</span>
                        @endif
                    </div>

                    <div class="lmsout-catalog-card__footer">
                        <div class="lmsout-catalog-card__pricing">
                            <div class="lmsout-catalog-card__price-row">
                                @if($isFree)
                                    <span class="lmsout-catalog-card__price is-free">{{ __('frontend.free') }}</span>
                                @elseif($hasDiscount)
                                    <span class="lmsout-catalog-card__price">{{ $course->formatPrice($course->sale_price, 2, 'symbol') }}</span>
                                    <span class="lmsout-catalog-card__price-old">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                @else
                                    <span class="lmsout-catalog-card__price">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                @endif
                            </div>
                        </div>

                        @if($course->requiresApplicantForm())
                            <a href="{{ route('courses.apply', $course->id) }}" class="lmsout-catalog-card__view-btn position-relative" style="z-index: 3;">
                                Apply
                            </a>
                        @else
                            <a href="{{ $cardCourseUrl }}" class="lmsout-catalog-card__view-btn position-relative" style="z-index: 3;">
                                View
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif
    @endforeach
    @once
        <style>
            .lmsout-card-share-icon {
                position: absolute;
                right: 10px;
                bottom: 10px;
                width: 30px;
                height: 30px;
                border-radius: 50%;
                border: 0;
                background: rgba(15, 23, 42, 0.68);
                color: #ffffff;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                cursor: pointer;
                z-index: 3;
                transition: background-color 0.15s ease, transform 0.15s ease;
            }
            .lmsout-card-share-icon:hover {
                background: #013ba6;
                transform: scale(1.08);
            }
        </style>
    @endonce
@else
    <div class="col-12">
        <div class="lmsout-catalog-empty text-center py-5">
            <div class="mb-3">
                <i class="fa-regular fa-folder-open fa-3x text-muted"></i>
            </div>
            <h5 class="fw-bold text-dark mb-1">{{ __('frontend.no_courses_found') }}</h5>
            <p class="text-muted small mb-0">Try adjusting your search or filter criteria to find more courses.</p>
        </div>
    </div>
@endif
