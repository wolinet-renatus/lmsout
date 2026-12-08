<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->title }} | {{ site_name() }}</title>
    <link rel="stylesheet" href="{{ asset('assets/front/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/front/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/front/css/video-js.css') }}">
    <style>
        html, body { margin: 0; padding: 0; background: #000; color: #fff; font-family: 'Inter', sans-serif; height: 100%; }
        .out-player-shell { background: #000; border-radius: 0; overflow: hidden; height: 100%; display: flex; flex-direction: column; }
        .out-player-stage { position: relative; background: #000; width: 100%; height: 100%; min-height: 240px; flex: 1; overflow: hidden; }
        .out-player-stage .video-js, .out-player-video { width: 100% !important; height: 100% !important; object-fit: contain; background: #000; display: block; }
        .out-player-poster { position: absolute; inset: 0; z-index: 2; cursor: pointer; }
        .out-player-poster-img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .out-player-poster-scrim { position: absolute; inset: 0; background: rgba(15, 23, 42, 0.22); display: flex; align-items: center; justify-content: center; transition: background-color 0.2s ease; }
        .out-player-poster:hover .out-player-poster-scrim { background: rgba(15, 23, 42, 0.36); }
        .out-player-hero-play-circle { width: 60px; height: 60px; border-radius: 50%; background: rgba(1, 59, 166, 0.92); border: 2px solid #F4ED2D; color: #ffffff; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; padding-left: 3px; box-shadow: 0 10px 28px rgba(15, 23, 42, 0.45); transition: transform 0.2s ease, background-color 0.2s ease; }
        .out-player-poster:hover .out-player-hero-play-circle { transform: scale(1.1); background: #013BA6; }
        .out-player-watermark { position: absolute; top: 12px; right: 12px; z-index: 3; pointer-events: none; user-select: none; background: rgba(15, 23, 42, 0.56); color: rgba(255,255,255,0.9); border: 1px solid rgba(244,237,45,0.42); font-size: 11px; font-weight: 700; padding: 2px 9px; border-radius: 6px; letter-spacing: 0.4px; }
        .vjs-autostart-hide .vjs-big-play-button { display: none !important; }
    </style>
</head>
<body>
    @include('courses.partials.native-out-player', ['course' => $course, 'isEmbedMode' => true, 'autoPlay' => false])
    <script src="{{ asset('assets/front/js/video.min.js') }}"></script>
    <script>
        @include('courses.partials.native-out-player-script')
    </script>
</body>
</html>
