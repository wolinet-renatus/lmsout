@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/front/css/video-js.css') }}">
        <style>
            .lmsout-catalog-card__thumb {
                position: relative;
                cursor: pointer;
                background: #0f172a;
                overflow: hidden;
            }
            .lmsout-catalog-card__thumb:focus-visible {
                outline: 2px solid var(--theme, #013ba6);
                outline-offset: -2px;
            }
            .lmsout-card-play-btn {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 48px;
                height: 48px;
                border-radius: 50%;
                background: rgba(1, 59, 166, 0.90);
                border: 2px solid #F4ED2D;
                color: #ffffff;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                padding-left: 3px;
                box-shadow: 0 8px 22px rgba(15, 23, 42, 0.40);
                pointer-events: none;
                transition: transform 0.2s ease, background-color 0.2s ease;
                z-index: 2;
            }
            .lmsout-catalog-card__thumb:hover .lmsout-card-play-btn {
                transform: translate(-50%, -50%) scale(1.1);
                background: #013ba6;
            }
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
            .lmsout-card-player-mount {
                position: absolute;
                inset: 0;
                z-index: 4;
                background: #000000;
            }
            .lmsout-card-player-mount .video-js,
            .lmsout-card-player-mount video {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover;
            }
            .vjs-autostart-hide .vjs-big-play-button {
                display: none !important;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="{{ asset('assets/front/js/video.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/course-card-player.js') }}?v={{ @filemtime(public_path('assets/front/js/course-card-player.js')) ?: time() }}"></script>
    @endpush
@endonce
