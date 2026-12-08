@php
    $isEmbedMode = !empty($isEmbedMode);
    $initialVideoUrl = $initialVideoUrl ?? ($course->intro_video_url ?: ($firstPreviewUrl ?? ''));
    $initialVideoTitle = $initialVideoTitle ?? ($course->title . ' — Course Overview');
    $shareUrl = route('courses.show', $course->id);
    $embedUrl = route('courses.embed', $course->id);
    $embedIframeCode = '<iframe src="' . $embedUrl . '" title="' . e($course->title) . '" width="100%" height="460" style="border:0;border-radius:12px;overflow:hidden;" allowfullscreen loading="lazy"></iframe>';
@endphp

<div class="out-player-shell {{ $isEmbedMode ? 'is-embed' : '' }}" id="outSovereignPlayerShell">
    {{-- Branded Top Strip --}}
    <div class="out-player-topbar">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <span class="out-player-brand-pill">
                <i class="fa-solid fa-shield-halved me-1"></i> OUT LMS
            </span>
            <span class="out-player-title text-truncate" id="outPlayerActiveTitle">{{ $initialVideoTitle }}</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <span class="out-player-stream-badge" id="outPlayerQualityBadge">
                {{ $initialVideoUrl ? 'Auto HD' : 'Preview' }}
            </span>
        </div>
    </div>

    {{-- Main Video / Poster Stage (Inline Playback — Zero Popup Modals) --}}
    <div class="out-player-stage" id="outSovereignPlayerStage">
        {{-- Persistent OUT LMS Watermark Overlay --}}
        <div class="out-player-watermark" aria-hidden="true">
            <i class="fa-solid fa-graduation-cap me-1"></i> OUT LMS
            <span class="opacity-75 ms-1">&bull; {{ Str::limit($course->title, 22) }}</span>
        </div>

        {{-- Poster Overlay (visible until Play is clicked) --}}
        <div class="out-player-poster {{ empty($autoPlay) ? '' : 'd-none' }}" id="outPlayerPosterOverlay">
            <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}" class="out-player-poster-img">
            <div class="out-player-poster-scrim">
                @if($initialVideoUrl)
                    <button type="button"
                        class="out-player-hero-play-btn"
                        id="outPlayerPosterPlayBtn"
                        data-video-url="{{ $initialVideoUrl }}"
                        data-video-title="{{ $initialVideoTitle }}"
                        aria-label="Play Course Video">
                        <span class="out-player-hero-play-circle">
                            <i class="fa-solid fa-play"></i>
                        </span>
                        <span class="out-player-hero-play-label">
                            <strong>Play Course Overview</strong>
                        </span>
                    </button>
                @else
                    <a href="#courseDetailsWorkspace"
                       class="out-player-hero-play-btn text-decoration-none"
                       onclick="document.getElementById('cdTabCurriculumBtn')?.click();">
                        <span class="out-player-hero-play-circle">
                            <i class="fa-solid fa-book-open"></i>
                        </span>
                        <span class="out-player-hero-play-label">
                            <strong>Explore Curriculum</strong>
                            <small>{{ $course->topics->count() }} Modules &bull; Interactive Lessons</small>
                        </span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Active Native HTML5 Video Player --}}
        <video id="outNativeCourseVideo"
            class="out-player-video {{ empty($autoPlay) ? 'd-none' : '' }}"
            controls
            playsinline
            preload="metadata"
            controlsList="nodownload"
            @if(!empty($autoPlay) && $initialVideoUrl) src="{{ $initialVideoUrl }}" autoplay @endif
            poster="{{ $course->thumbnail }}">
            Your browser does not support video playback.
        </video>
    </div>

    {{-- Sovereign Controls Toolbar: Quality, Speed, Share, Embed, PiP, Fullscreen --}}
    <div class="out-player-controls-bar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="out-ctrl-btn" id="outBtnPlayPause" title="Play / Pause">
                <i class="fa-solid fa-play"></i> <span>Play</span>
            </button>
            <button type="button" class="out-ctrl-btn" id="outBtnRewind10" title="Rewind 10s">
                <i class="fa-solid fa-rotate-left"></i> -10s
            </button>
            <button type="button" class="out-ctrl-btn" id="outBtnForward10" title="Forward 10s">
                <i class="fa-solid fa-rotate-right"></i> +10s
            </button>

            <div class="out-ctrl-select-wrap">
                <i class="fa-solid fa-sliders text-warning"></i>
                <select id="outQualitySelect" class="out-ctrl-select" aria-label="Video Quality">
                    <option value="auto" selected>Quality: Auto (HD)</option>
                    <option value="720">720p HD</option>
                    <option value="480">480p SD</option>
                    <option value="360">360p Data Saver</option>
                </select>
            </div>

            <div class="out-ctrl-select-wrap">
                <i class="fa-solid fa-gauge-high text-info"></i>
                <select id="outSpeedSelect" class="out-ctrl-select" aria-label="Playback Speed">
                    <option value="0.75">0.75x</option>
                    <option value="1" selected>1.0x</option>
                    <option value="1.25">1.25x</option>
                    <option value="1.5">1.5x</option>
                    <option value="2">2.0x</option>
                </select>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="out-ctrl-btn" id="outBtnToggleShare" title="Share Course Link">
                <i class="fa-solid fa-share-nodes"></i> <span>Share</span>
            </button>
            <button type="button" class="out-ctrl-btn" id="outBtnToggleEmbed" title="Embed Video">
                <i class="fa-solid fa-code"></i> <span>Embed</span>
            </button>
            <button type="button" class="out-ctrl-btn" id="outBtnPiP" title="Picture-in-Picture">
                <i class="fa-solid fa-clone"></i>
            </button>
            <button type="button" class="out-ctrl-btn" id="outBtnFullscreen" title="Fullscreen">
                <i class="fa-solid fa-expand"></i>
            </button>
        </div>
    </div>

    {{-- Inline Share Link Drawer --}}
    <div class="out-player-drawer d-none" id="outShareDrawer">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <strong class="small text-white"><i class="fa-solid fa-share-nodes text-warning me-1"></i> Share Course</strong>
            <button type="button" class="btn btn-sm btn-link text-white-50 p-0" onclick="document.getElementById('outShareDrawer').classList.add('d-none')">&times;</button>
        </div>
        <div class="input-group input-group-sm mb-2">
            <input type="text" class="form-control bg-dark text-white border-secondary" id="outShareUrlInput" value="{{ $shareUrl }}" readonly>
            <button type="button" class="btn btn-warning fw-bold text-dark" id="outBtnCopyShare">
                <i class="fa-regular fa-copy me-1"></i> Copy Link
            </button>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="https://wa.me/?text={{ urlencode($course->title . ' — ' . $shareUrl) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:12px;">
                <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
            </a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($shareUrl) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info py-0 px-2" style="font-size:12px;">
                <i class="fa-brands fa-linkedin me-1"></i> LinkedIn
            </a>
            <a href="mailto:?subject={{ urlencode($course->title) }}&body={{ urlencode($shareUrl) }}" class="btn btn-sm btn-outline-light py-0 px-2" style="font-size:12px;">
                <i class="fa-regular fa-envelope me-1"></i> Email
            </a>
        </div>
    </div>

    {{-- Inline OUT LMS Embed Code Drawer (Zero YouTube) --}}
    <div class="out-player-drawer d-none" id="outEmbedDrawer">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <strong class="small text-white"><i class="fa-solid fa-code text-warning me-1"></i> Embed Video</strong>
            <button type="button" class="btn btn-sm btn-link text-white-50 p-0" onclick="document.getElementById('outEmbedDrawer').classList.add('d-none')">&times;</button>
        </div>
        <textarea class="form-control form-control-sm bg-dark text-light border-secondary font-monospace mb-2" id="outEmbedCodeInput" rows="2" readonly style="font-size:11.5px;">{{ $embedIframeCode }}</textarea>
        <div class="d-flex justify-content-between align-items-center">
            <small class="text-white-50">Copy and paste this snippet to embed the course overview.</small>
            <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" id="outBtnCopyEmbed">
                <i class="fa-regular fa-copy me-1"></i> Copy Embed Code
            </button>
        </div>
    </div>
</div>
