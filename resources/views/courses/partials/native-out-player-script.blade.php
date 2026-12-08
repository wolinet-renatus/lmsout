(function () {
    const shell = document.getElementById('outSovereignPlayerShell');
    if (!shell) return;

    const stage = document.getElementById('outSovereignPlayerStage');
    const poster = document.getElementById('outPlayerPosterOverlay');
    const watermark = document.getElementById('outPlayerWatermark');
    const video = document.getElementById('outNativeCourseVideo');
    const activeTitle = document.getElementById('outPlayerActiveTitle');
    const qualityBadge = document.getElementById('outPlayerQualityBadge');
    const btnPlayPause = document.getElementById('outBtnPlayPause');
    const btnRew = document.getElementById('outBtnRewind10');
    const btnFwd = document.getElementById('outBtnForward10');
    const speedSel = document.getElementById('outSpeedSelect');
    const qualitySel = document.getElementById('outQualitySelect');
    const btnPiP = document.getElementById('outBtnPiP');
    const btnFs = document.getElementById('outBtnFullscreen');
    const btnShare = document.getElementById('outBtnToggleShare');
    const btnEmbed = document.getElementById('outBtnToggleEmbed');
    const shareDrawer = document.getElementById('outShareDrawer');
    const embedDrawer = document.getElementById('outEmbedDrawer');

    let currentSourceUrl = video?.getAttribute('src') || poster?.getAttribute('data-video-url') || '';
    let vjsPlayer = null;

    function enforceMobileInlineAttrs(el) {
        if (!el) return;
        el.playsInline = true;
        el.setAttribute('playsinline', '');
        el.setAttribute('webkit-playsinline', '');
        el.setAttribute('x5-playsinline', 'true');
        el.setAttribute('x5-video-player-type', 'h5');
    }

    enforceMobileInlineAttrs(video);

    // Pre-warm Video.js on page load if available and initial source exists
    if (video && typeof window.videojs === 'function') {
        vjsPlayer = window.videojs(video, {
            controls: true,
            fluid: false,
            fill: true,
            autoplay: false,
            playsinline: true,
            nativeControlsForTouch: false,
            preload: currentSourceUrl ? 'auto' : 'metadata',
        });
        const vjsTech = vjsPlayer.el()?.querySelector('video');
        enforceMobileInlineAttrs(vjsTech);
    }

    function getActiveMediaEl() {
        return vjsPlayer ? (vjsPlayer.el()?.querySelector('video') || video) : video;
    }

    function syncPlayBtnUI() {
        const mediaEl = getActiveMediaEl();
        if (!btnPlayPause || !mediaEl) return;
        const playing = !mediaEl.paused && !mediaEl.ended;
        btnPlayPause.innerHTML = playing
            ? '<i class="fa-solid fa-pause"></i> <span>Pause</span>'
            : '<i class="fa-solid fa-play"></i> <span>Play</span>';
    }

    function playInlineVideo(url, title) {
        if (!url || !video) return;
        currentSourceUrl = url;
        if (title && activeTitle) {
            activeTitle.textContent = title;
        }
        if (poster) poster.classList.add('d-none');
        if (watermark) watermark.classList.remove('d-none');

        const mime = url.includes('.m3u8') ? 'application/x-mpegURL' : 'video/mp4';

        if (vjsPlayer) {
            vjsPlayer.el()?.classList.remove('d-none');
            vjsPlayer.addClass('vjs-autostart-hide');
            const techEl = vjsPlayer.el()?.querySelector('video');
            enforceMobileInlineAttrs(techEl);

            if (vjsPlayer.currentSrc() !== url) {
                vjsPlayer.src({ src: url, type: mime });
            }
            // Synchronous .play() inside the user's click/tap gesture for 0ms inline playback
            const p = vjsPlayer.play();
            if (p && typeof p.catch === 'function') p.catch(() => {});
            vjsPlayer.one('playing', () => vjsPlayer.removeClass('vjs-autostart-hide'));
            vjsPlayer.one('pause', () => vjsPlayer.removeClass('vjs-autostart-hide'));
        } else {
            video.classList.remove('d-none');
            enforceMobileInlineAttrs(video);
            if (video.getAttribute('src') !== url) {
                video.src = url;
            }
            const p = video.play();
            if (p && typeof p.catch === 'function') p.catch(() => {});
        }
        syncPlayBtnUI();
    }

    window.outPlayInlineCourseVideo = playInlineVideo;

    function handlePosterActivate() {
        if (!poster) return;
        const url = poster.getAttribute('data-video-url');
        const title = poster.getAttribute('data-video-title');
        if (url) {
            playInlineVideo(url, title);
        } else {
            document.getElementById('cdTabCurriculumBtn')?.click();
            document.getElementById('courseDetailsWorkspace')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    if (poster) {
        poster.addEventListener('click', handlePosterActivate);
        poster.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handlePosterActivate();
            }
        });
    }

    if (btnPlayPause && video) {
        btnPlayPause.addEventListener('click', function () {
            const mediaEl = getActiveMediaEl();
            if (poster && !poster.classList.contains('d-none') && currentSourceUrl) {
                playInlineVideo(currentSourceUrl, activeTitle?.textContent);
                return;
            }
            if (!mediaEl?.getAttribute('src') && !vjsPlayer?.currentSrc() && currentSourceUrl) {
                playInlineVideo(currentSourceUrl, activeTitle?.textContent);
                return;
            }
            if (vjsPlayer) {
                if (vjsPlayer.paused()) {
                    vjsPlayer.play().catch(() => {});
                } else {
                    vjsPlayer.pause();
                }
            } else if (mediaEl) {
                if (mediaEl.paused) {
                    mediaEl.play().catch(() => {});
                } else {
                    mediaEl.pause();
                }
            }
            syncPlayBtnUI();
        });
        const listenerTarget = vjsPlayer || video;
        listenerTarget.on ? listenerTarget.on('play', syncPlayBtnUI) : video.addEventListener('play', syncPlayBtnUI);
        listenerTarget.on ? listenerTarget.on('pause', syncPlayBtnUI) : video.addEventListener('pause', syncPlayBtnUI);
        listenerTarget.on ? listenerTarget.on('ended', syncPlayBtnUI) : video.addEventListener('ended', syncPlayBtnUI);
    }

    if (btnRew && video) {
        btnRew.addEventListener('click', () => {
            if (vjsPlayer) {
                vjsPlayer.currentTime(Math.max(0, (vjsPlayer.currentTime() || 0) - 10));
            } else {
                video.currentTime = Math.max(0, (video.currentTime || 0) - 10);
            }
        });
    }
    if (btnFwd && video) {
        btnFwd.addEventListener('click', () => {
            if (vjsPlayer) {
                vjsPlayer.currentTime(Math.min(vjsPlayer.duration() || 999999, (vjsPlayer.currentTime() || 0) + 10));
            } else {
                video.currentTime = Math.min(video.duration || 999999, (video.currentTime || 0) + 10);
            }
        });
    }
    if (speedSel && video) {
        speedSel.addEventListener('change', function () {
            const r = parseFloat(this.value) || 1.0;
            if (vjsPlayer) vjsPlayer.playbackRate(r);
            else video.playbackRate = r;
        });
    }
    if (qualitySel && qualityBadge) {
        qualitySel.addEventListener('change', function () {
            const val = this.value;
            qualityBadge.textContent = val === 'auto' ? 'Auto HD' : `${val}p`;
        });
    }
    if (btnPiP && video) {
        btnPiP.addEventListener('click', async () => {
            const mediaEl = getActiveMediaEl();
            try {
                if (document.pictureInPictureElement) {
                    await document.exitPictureInPicture();
                } else if (document.pictureInPictureEnabled && mediaEl && (!poster || poster.classList.contains('d-none'))) {
                    await mediaEl.requestPictureInPicture();
                }
            } catch (e) {}
        });
    }
    if (btnFs && stage) {
        btnFs.addEventListener('click', () => {
            if (document.fullscreenElement) {
                document.exitFullscreen().catch(() => {});
            } else if (stage.requestFullscreen) {
                stage.requestFullscreen().catch(() => {});
            }
        });
    }

    if (btnShare && shareDrawer) {
        btnShare.addEventListener('click', () => {
            embedDrawer?.classList.add('d-none');
            shareDrawer.classList.toggle('d-none');
        });
    }
    if (btnEmbed && embedDrawer) {
        btnEmbed.addEventListener('click', () => {
            shareDrawer?.classList.add('d-none');
            embedDrawer.classList.toggle('d-none');
        });
    }

    function bindCopy(btnId, inputId, successLabel) {
        const btn = document.getElementById(btnId);
        const inp = document.getElementById(inputId);
        if (!btn || !inp) return;
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(inp.value);
            } catch (e) {
                inp.select();
                document.execCommand('copy');
            }
            const orig = btn.innerHTML;
            btn.innerHTML = `<i class="fa-solid fa-check me-1"></i> ${successLabel}`;
            setTimeout(() => { btn.innerHTML = orig; }, 1800);
        });
    }
    bindCopy('outBtnCopyShare', 'outShareUrlInput', 'Copied!');
    bindCopy('outBtnCopyEmbed', 'outEmbedCodeInput', 'Copied!');

    document.querySelectorAll('.lesson-preview-play').forEach(el => {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            const url = this.getAttribute('data-video-url');
            const title = this.getAttribute('data-lesson-title') || activeTitle?.textContent;
            if (!url) return;
            shell.scrollIntoView({ behavior: 'smooth', block: 'center' });
            playInlineVideo(url, title);
        });
    });
})();
