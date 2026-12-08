(function () {
    const shell = document.getElementById('outSovereignPlayerShell');
    if (!shell) return;

    const stage = document.getElementById('outSovereignPlayerStage');
    const poster = document.getElementById('outPlayerPosterOverlay');
    const posterPlayBtn = document.getElementById('outPlayerPosterPlayBtn');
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

    let currentSourceUrl = video?.getAttribute('src') || posterPlayBtn?.getAttribute('data-video-url') || '';

    function syncPlayBtnUI() {
        if (!btnPlayPause || !video) return;
        const playing = !video.paused && !video.ended;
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
        video.classList.remove('d-none');

        if (video.getAttribute('src') !== url) {
            video.src = url;
            video.load();
        }
        const playPromise = video.play();
        if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(() => {});
        }
        syncPlayBtnUI();
    }

    window.outPlayInlineCourseVideo = playInlineVideo;

    if (posterPlayBtn) {
        posterPlayBtn.addEventListener('click', function () {
            const url = this.getAttribute('data-video-url');
            const title = this.getAttribute('data-video-title');
            if (url) {
                playInlineVideo(url, title);
            }
        });
    }

    if (btnPlayPause && video) {
        btnPlayPause.addEventListener('click', function () {
            if (!video.getAttribute('src') && currentSourceUrl) {
                playInlineVideo(currentSourceUrl, activeTitle?.textContent);
                return;
            }
            if (video.paused) {
                video.play().catch(() => {});
            } else {
                video.pause();
            }
            syncPlayBtnUI();
        });
        video.addEventListener('play', syncPlayBtnUI);
        video.addEventListener('pause', syncPlayBtnUI);
        video.addEventListener('ended', syncPlayBtnUI);
    }

    if (btnRew && video) {
        btnRew.addEventListener('click', () => {
            video.currentTime = Math.max(0, (video.currentTime || 0) - 10);
        });
    }
    if (btnFwd && video) {
        btnFwd.addEventListener('click', () => {
            video.currentTime = Math.min(video.duration || 999999, (video.currentTime || 0) + 10);
        });
    }
    if (speedSel && video) {
        speedSel.addEventListener('change', function () {
            video.playbackRate = parseFloat(this.value) || 1.0;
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
            try {
                if (document.pictureInPictureElement) {
                    await document.exitPictureInPicture();
                } else if (document.pictureInPictureEnabled && !video.classList.contains('d-none')) {
                    await video.requestPictureInPicture();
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
