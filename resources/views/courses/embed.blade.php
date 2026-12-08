<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->title }} | {{ site_name() }}</title>
    <link rel="stylesheet" href="{{ asset('assets/front/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/front/css/all.min.css') }}">
    <style>
        html, body { margin: 0; padding: 0; background: #0f172a; color: #fff; font-family: 'Inter', sans-serif; }
        .out-player-shell { background: #0f172a; border-radius: 0; overflow: hidden; }
        .out-player-topbar { background: linear-gradient(135deg, #013BA6 0%, #0f172a 100%); padding: 8px 14px; display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #F4ED2D; }
        .out-player-brand-pill { background: #F4ED2D; color: #013BA6; font-size: 11px; font-weight: 800; padding: 3px 9px; border-radius: 999px; letter-spacing: 0.4px; }
        .out-player-title { font-size: 13px; font-weight: 600; color: #fff; }
        .out-player-stream-badge { background: rgba(255,255,255,0.14); color: #fff; font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 999px; }
        .out-player-stage { position: relative; background: #000; aspect-ratio: 16 / 9; max-height: 76vh; width: 100%; overflow: hidden; }
        .out-player-video { width: 100%; height: 100%; object-fit: contain; background: #000; display: block; }
        .out-player-poster { position: absolute; inset: 0; z-index: 2; }
        .out-player-poster-img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .out-player-poster-scrim { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(15,23,42,0.35), rgba(15,23,42,0.72)); display: flex; align-items: center; justify-content: center; }
        .out-player-hero-play-btn { display: inline-flex; align-items: center; gap: 12px; background: rgba(1,59,166,0.92); color: #fff; border: 2px solid #F4ED2D; border-radius: 999px; padding: 10px 22px 10px 12px; cursor: pointer; box-shadow: 0 10px 28px rgba(1,59,166,0.45); }
        .out-player-hero-play-circle { width: 46px; height: 46px; border-radius: 50%; background: #F4ED2D; color: #013BA6; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; }
        .out-player-hero-play-label { text-align: left; display: flex; flex-direction: column; line-height: 1.25; }
        .out-player-watermark { position: absolute; top: 14px; right: 14px; z-index: 3; pointer-events: none; user-select: none; background: rgba(15, 23, 42, 0.58); color: rgba(255,255,255,0.9); border: 1px solid rgba(244,237,45,0.45); font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 6px; letter-spacing: 0.4px; }
        .out-player-controls-bar { background: #111827; padding: 8px 14px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; border-top: 1px solid #1f2937; }
        .out-ctrl-btn { background: rgba(255,255,255,0.08); color: #f8fafc; border: 1px solid rgba(255,255,255,0.16); border-radius: 6px; padding: 4px 10px; font-size: 12px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
        .out-ctrl-btn:hover { background: #013BA6; border-color: #F4ED2D; color: #fff; }
        .out-ctrl-select-wrap { display: inline-flex; align-items: center; gap: 5px; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16); border-radius: 6px; padding: 2px 8px; }
        .out-ctrl-select { background: transparent; color: #fff; border: 0; font-size: 12px; font-weight: 600; outline: none; cursor: pointer; }
        .out-ctrl-select option { background: #0f172a; color: #fff; }
        .out-player-drawer { background: #1e293b; border-top: 1px solid #334155; padding: 12px 14px; }
    </style>
</head>
<body>
    @include('courses.partials.native-out-player', ['course' => $course, 'isEmbedMode' => true, 'autoPlay' => false])
    <script>
        @include('courses.partials.native-out-player-script')
    </script>
</body>
</html>
