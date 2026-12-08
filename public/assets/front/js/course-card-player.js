(function () {
    'use strict';

    const activePlayers = new WeakMap();

    function applyMobileInlineAttrs(videoEl) {
        if (!videoEl) return;
        videoEl.playsInline = true;
        videoEl.setAttribute('playsinline', '');
        videoEl.setAttribute('webkit-playsinline', '');
        videoEl.setAttribute('x5-playsinline', 'true');
        videoEl.setAttribute('x5-video-player-type', 'h5');
    }

    function stopOtherPlayers(exceptEl) {
        document.querySelectorAll('.lmsout-card-player-mount video').forEach((v) => {
            if (v !== exceptEl && !v.paused) {
                try { v.pause(); } catch (e) {}
            }
        });
    }

    function startCardPlayback(thumbEl) {
        const videoUrl = thumbEl.getAttribute('data-video-url') || '';
        const courseUrl = thumbEl.getAttribute('data-course-url') || '';
        if (!videoUrl) {
            if (courseUrl) window.location.href = courseUrl;
            return;
        }

        const mount = thumbEl.querySelector('.lmsout-card-player-mount');
        if (!mount) return;

        if (activePlayers.has(thumbEl)) {
            const existing = activePlayers.get(thumbEl);
            stopOtherPlayers(existing.videoEl);
            if (existing.vjs) {
                existing.vjs.play().catch(() => {});
            } else {
                existing.videoEl.play().catch(() => {});
            }
            return;
        }

        const mime = thumbEl.getAttribute('data-video-mime') || (videoUrl.includes('.m3u8') ? 'application/x-mpegURL' : 'video/mp4');
        const videoEl = document.createElement('video');
        videoEl.className = 'video-js vjs-default-skin vjs-big-play-centered vjs-autostart-hide';
        videoEl.controls = true;
        videoEl.preload = 'auto';
        videoEl.setAttribute('controlsList', 'nodownload');
        applyMobileInlineAttrs(videoEl);

        const sourceEl = document.createElement('source');
        sourceEl.src = videoUrl;
        sourceEl.type = mime;
        videoEl.appendChild(sourceEl);

        mount.innerHTML = '';
        mount.appendChild(videoEl);
        mount.classList.remove('d-none');

        stopOtherPlayers(videoEl);

        let vjsInstance = null;
        if (typeof window.videojs === 'function') {
            vjsInstance = window.videojs(videoEl, {
                controls: true,
                fluid: false,
                fill: true,
                autoplay: false,
                playsinline: true,
                nativeControlsForTouch: false,
                preload: 'auto',
            });
            vjsInstance.addClass('vjs-autostart-hide');
            const vjsTechEl = vjsInstance.el()?.querySelector('video');
            applyMobileInlineAttrs(vjsTechEl);

            // Synchronous play() inside user click/tap gesture for 0ms inline playback
            const p = vjsInstance.play();
            if (p && typeof p.catch === 'function') p.catch(() => {});
            vjsInstance.one('playing', () => vjsInstance.removeClass('vjs-autostart-hide'));
            vjsInstance.one('pause', () => vjsInstance.removeClass('vjs-autostart-hide'));
        } else {
            const p = videoEl.play();
            if (p && typeof p.catch === 'function') p.catch(() => {});
        }

        activePlayers.set(thumbEl, { videoEl, vjs: vjsInstance });
    }

    function initCardPlayers() {
        const thumbs = document.querySelectorAll('.lmsout-catalog-card__thumb');
        if (!thumbs.length) return;

        // Pre-warm Video.js on page load if playable cards exist
        const hasPlayable = Array.from(thumbs).some((el) => !!el.getAttribute('data-video-url'));
        if (hasPlayable && typeof window.videojs === 'function') {
            window.videojs.options.playsinline = true;
        }

        thumbs.forEach((thumb) => {
            if (thumb.dataset.playerBound === '1') return;
            thumb.dataset.playerBound = '1';

            thumb.addEventListener('click', function (e) {
                if (e.target.closest('.lmsout-card-share-icon') || e.target.closest('.lmsout-card-player-mount')) {
                    return;
                }
                e.preventDefault();
                startCardPlayback(this);
            });

            thumb.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    if (e.target.closest('.lmsout-card-share-icon')) return;
                    e.preventDefault();
                    startCardPlayback(this);
                }
            });
        });

        document.querySelectorAll('.lmsout-card-share-icon').forEach((btn) => {
            if (btn.dataset.shareBound === '1') return;
            btn.dataset.shareBound = '1';
            btn.addEventListener('click', async function (e) {
                e.preventDefault();
                e.stopPropagation();
                const url = this.getAttribute('data-share-url') || window.location.href;
                try {
                    await navigator.clipboard.writeText(url);
                } catch (err) {}
                if (window.ToastMagic && typeof window.ToastMagic.success === 'function') {
                    window.ToastMagic.success('Course link copied!');
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCardPlayers);
    } else {
        initCardPlayers();
    }
})();
