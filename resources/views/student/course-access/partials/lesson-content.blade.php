<div class="lesson-content">
    <div class="mhq-courses-details-area">
        <div class="mhq-courses-details-wrapper">
            <div class="mhq-left-content">
                <h3 class="mb-4">
                    {{ $lesson->title }}
                    @if ($lesson->is_live)
                        <span class="badge bg-danger ms-2" style="font-size: 14px; vertical-align: middle;">
                            <i class="fas fa-broadcast-tower me-1"></i> {{ __('frontend.live') }}
                        </span>
                    @endif
                </h3>

                {{-- Live Class Banner (when lesson is linked to a live class) --}}
                @if ($videoData && ($videoData['is_live'] ?? false) && $videoData['live_class'])
                    @php $lc = $videoData['live_class']; @endphp

                    @if ($lc['status'] === 'live')
                        {{-- Currently Live --}}
                        <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); border-radius: 16px; padding: 30px; color: #fff; margin-bottom: 25px; position: relative; overflow: hidden;">
                            <div style="position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; border-radius: 50%; background: rgba(255,255,255,0.08);"></div>
                            <div style="position: relative; z-index: 1;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                                    <span style="display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.2); padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase;">
                                        <span style="width: 8px; height: 8px; border-radius: 50%; background: #fff; animation: livePulse 1.5s infinite;"></span>
                                        Live Now
                                    </span>
                                </div>
                                <h4 style="font-size: 20px; font-weight: 800; color: #fff; margin-bottom: 8px;">{{ $lc['title'] }}</h4>
                                <p style="opacity: 0.85; margin-bottom: 20px; font-size: 14px;">
                                    This session is currently live. Click below to join.
                                    @if ($lc['duration_minutes'])
                                        <span class="mx-2">•</span> Duration: {{ $lc['duration_minutes'] }} min
                                    @endif
                                </p>
                                <a href="{{ $lc['join_url'] }}" target="_blank" rel="noopener"
                                   style="display: inline-flex; align-items: center; gap: 8px; background: #fff; color: #dc3545; padding: 12px 28px; border-radius: 12px; font-weight: 700; font-size: 15px; text-decoration: none; box-shadow: 0 4px 15px rgba(0,0,0,0.15);">
                                    <i class="fas fa-video"></i> Join Live Session
                                </a>
                            </div>
                        </div>
                        <style>@keyframes livePulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }</style>

                    @elseif ($lc['status'] === 'scheduled')
                        {{-- Scheduled / Upcoming --}}
                        <div style="background: linear-gradient(135deg, #013ba6 0%, #228ddd 100%); border-radius: 16px; padding: 30px; color: #fff; margin-bottom: 25px; position: relative; overflow: hidden;">
                            <div style="position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; border-radius: 50%; background: rgba(255,255,255,0.08);"></div>
                            <div style="position: relative; z-index: 1;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                                    <span style="background: rgba(255,255,255,0.15); padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase;">
                                        <i class="fas fa-clock me-1"></i> Scheduled Live Class
                                    </span>
                                </div>
                                <h4 style="font-size: 20px; font-weight: 800; color: #fff; margin-bottom: 8px;">{{ $lc['title'] }}</h4>
                                <p style="opacity: 0.85; margin-bottom: 20px; font-size: 14px;">
                                    <i class="fas fa-calendar me-1"></i> {{ $lc['scheduled_at_formatted'] }}
                                    @if ($lc['duration_minutes'])
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-hourglass-half me-1"></i> {{ $lc['duration_minutes'] }} min
                                    @endif
                                </p>
                                <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                                    @if ($lc['minutes_until'] <= 30 && $lc['minutes_until'] > 0)
                                        <a href="{{ $lc['join_url'] }}" target="_blank" rel="noopener"
                                           style="display: inline-flex; align-items: center; gap: 8px; background: #fff; color: #013ba6; padding: 10px 24px; border-radius: 10px; font-weight: 700; text-decoration: none;">
                                            <i class="fas fa-video"></i> Join Early
                                        </a>
                                    @endif
                                    <div style="background: rgba(255,255,255,0.12); padding: 8px 18px; border-radius: 10px; text-align: center;">
                                        <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.8;">Starts in</div>
                                        <div style="font-size: 18px; font-weight: 800;">
                                            @if ($lc['minutes_until'] > 1440)
                                                {{ floor($lc['minutes_until'] / 1440) }}d {{ floor(($lc['minutes_until'] % 1440) / 60) }}h
                                            @elseif ($lc['minutes_until'] > 60)
                                                {{ floor($lc['minutes_until'] / 60) }}h {{ $lc['minutes_until'] % 60 }}m
                                            @elseif ($lc['minutes_until'] > 0)
                                                {{ $lc['minutes_until'] }}m
                                            @else
                                                Starting soon...
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    @elseif ($lc['status'] === 'ended')
                        {{-- Ended – show recording if available, otherwise info banner --}}
                        @if ($videoData['url'])
                            {{-- Recording available – render the normal video player below --}}
                            <div style="background: #eef5fc; border-radius: 12px; padding: 15px 20px; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-video" style="color: #013ba6;"></i>
                                <span style="font-size: 14px; color: #333;">
                                    <strong>Live session ended.</strong> Watch the recording below.
                                </span>
                            </div>
                        @else
                            <div style="background: #f5f5f5; border-radius: 12px; padding: 25px; text-align: center; margin-bottom: 20px;">
                                <i class="fas fa-video-slash" style="font-size: 36px; color: #999; margin-bottom: 10px;"></i>
                                <p style="color: #666; margin: 0;">This live session has ended. No recording is available.</p>
                            </div>
                        @endif

                    @elseif ($lc['status'] === 'cancelled')
                        <div style="background: #fce4ec; border-radius: 12px; padding: 20px; margin-bottom: 20px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-times-circle" style="color: #c62828; font-size: 20px;"></i>
                                <span style="font-weight: 600; color: #c62828;">This live class has been cancelled.</span>
                            </div>
                        </div>
                    @endif

                    {{-- Only render SCLMS Native Player if ended + has recording --}}
                    @if ($lc['status'] === 'ended' && $videoData['url'])
                        <div class="lmsout-player-card rounded-4 overflow-hidden shadow-sm border-0 mb-2" style="background:#0f172a;">
                            <div class="d-flex align-items-center justify-content-between px-3 py-2" style="background: linear-gradient(135deg, #013BA6 0%, #0f172a 100%); color:#fff; border-bottom:2px solid #F4ED2D;">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge" style="background:#F4ED2D;color:#013BA6;font-weight:700;font-size:11px;">SCLMS PLAYER</span>
                                    <span class="small fw-semibold text-white">{{ $lesson->title }}</span>
                                </div>
                                <span class="badge bg-info text-dark" style="font-size:11px;"><i class="fas fa-broadcast-tower me-1"></i> Live Recording</span>
                            </div>
                            <div id="video-player-container">
                                <video id="lesson-video-player" class="video-js vjs-default-skin vjs-big-play-centered w-100" controls preload="auto" playsinline webkit-playsinline x5-playsinline="true" x5-video-player-type="h5"
                                    data-setup='{"playsinline":true,"nativeControlsForTouch":false}'>
                                    <source src="{{ $videoData['url'] }}" type="{{ $videoData['mime_type'] ?? 'video/mp4' }}">
                                </video>
                            </div>
                        </div>
                    @endif

                @elseif (!empty($lesson->interactive_config) || in_array($lesson->lesson_type, ['checklist', 'table', 'board', 'forum'], true) || ($lesson->lesson_type === 'interactive' && empty($videoData['is_moodle'])))
                    @php
                        $icfg = is_array($lesson->interactive_config) ? $lesson->interactive_config : [];
                        $actType = $icfg['activity_type'] ?? $lesson->lesson_type ?? 'flashcards';
                        $syncUrl = route('student.courses.lesson.moodle_sync', ['courseId' => ($course->id ?? $lesson->topic->course_id), 'lessonId' => $lesson->id]);
                    @endphp
                    <div class="card border-0 shadow-sm mb-4 overflow-hidden" style="border-radius:16px;">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-3 px-4"
                             style="background: linear-gradient(135deg, #013BA6 0%, #228DDD 100%); color:#fff; border-bottom:3px solid #F4ED2D;">
                            <div class="d-flex align-items-center gap-2">
                                <span style="background:rgba(255,255,255,0.18);padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;">
                                    <i class="fas fa-puzzle-piece me-1"></i> {{ strtoupper(str_replace('_', ' ', $actType)) }}
                                </span>
                                <h5 class="mb-0 text-white fw-bold" style="font-size:16px;">{{ $lesson->title }}</h5>
                            </div>
                            <button type="button" class="btn btn-sm fw-bold" style="background:#F4ED2D;color:#013BA6;"
                                onclick="(async function(btn){btn.disabled=true;try{const r=await fetch('{{ $syncUrl }}',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify({completed:true,score:100})});const d=await r.json();if(d.success){btn.innerHTML='<i class=\'fas fa-check-circle me-1\'></i> Mastery Saved (100%)';document.getElementById('mark-complete-btn')?.click();}else{btn.disabled=false;}}catch(e){btn.disabled=false;}})(this)">
                                <i class="fas fa-check-double me-1"></i> Complete &amp; Record Score
                            </button>
                        </div>
                        <div class="card-body p-4 bg-white">
                            @if ($actType === 'flashcards' || $actType === 'drag_drop')
                                @php $cards = is_array($icfg['cards'] ?? null) ? $icfg['cards'] : [['front' => 'Core Concept', 'back' => 'Click a card to flip and verify your recall.']]; @endphp
                                <p class="small text-muted mb-3">Click any card to flip between prompt and answer:</p>
                                <div class="row g-3">
                                    @foreach ($cards as $cIdx => $card)
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 border bg-light h-100" style="cursor:pointer;min-height:110px;"
                                                 onclick="const f=this.querySelector('.fc-front'),b=this.querySelector('.fc-back');if(b.classList.contains('d-none')){f.classList.add('d-none');b.classList.remove('d-none');this.style.background='#eef6ff';}else{b.classList.add('d-none');f.classList.remove('d-none');this.style.background='';}">
                                                <div class="d-flex justify-content-between small text-primary fw-bold mb-1">
                                                    <span>Card #{{ $cIdx + 1 }}</span><span><i class="fas fa-sync-alt"></i> Flip</span>
                                                </div>
                                                <div class="fc-front fw-semibold text-dark">{{ $card['front'] ?? '' }}</div>
                                                <div class="fc-back d-none text-success fw-semibold">{{ $card['back'] ?? '' }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($actType === 'checklist')
                                @php $tasks = is_array($icfg['items'] ?? null) ? $icfg['items'] : ['Complete lesson reading', 'Verify key takeaways']; @endphp
                                <div class="list-group">
                                    @foreach ($tasks as $tIdx => $taskText)
                                        @php $taskLabel = is_array($taskText) ? ($taskText['label'] ?? $taskText['text'] ?? '') : (string) $taskText; @endphp
                                        <label class="list-group-item d-flex align-items-center gap-3" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input mt-0" onchange="const all=this.closest('.list-group').querySelectorAll('input[type=checkbox]');const done=[...all].filter(i=>i.checked).length;if(done===all.length){document.getElementById('mark-complete-btn')?.removeAttribute('disabled');}">
                                            <span>{{ $taskLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif ($actType === 'table')
                                @php
                                    $cols = is_array($icfg['columns'] ?? null) ? $icfg['columns'] : ['Item', 'Observation', 'Status'];
                                    $rows = is_array($icfg['rows'] ?? null) ? $icfg['rows'] : [];
                                @endphp
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover align-middle mb-2" id="nativeCollabTable-{{ $lesson->id }}">
                                        <thead class="table-light"><tr>@foreach($cols as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
                                        <tbody>
                                            @forelse ($rows as $row)
                                                <tr>@foreach ($cols as $cIdx => $col)<td contenteditable="true">{{ $row[$cIdx] ?? '' }}</td>@endforeach</tr>
                                            @empty
                                                <tr>@foreach ($cols as $col)<td contenteditable="true">Enter note...</td>@endforeach</tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="const tb=document.querySelector('#nativeCollabTable-{{ $lesson->id }} tbody');const tr=tb.rows[0].cloneNode(true);[...tr.cells].forEach(c=>c.textContent='New entry');tb.appendChild(tr);"><i class="fas fa-plus me-1"></i>Add Row</button>
                            @elseif ($actType === 'board')
                                @php
                                    $bCols = is_array($icfg['columns'] ?? null) ? $icfg['columns'] : ['Ideas', 'In Progress', 'Verified'];
                                    $bNotes = is_array($icfg['notes'] ?? null) ? $icfg['notes'] : [];
                                @endphp
                                <div class="row g-3">
                                    @foreach ($bCols as $bCol)
                                        @php
                                            $colNotes = array_values(array_filter($bNotes, fn ($n) => is_array($n) && (($n['column'] ?? '') === $bCol)));
                                        @endphp
                                        <div class="col-md-4">
                                            <div class="p-3 rounded-3 bg-light border h-100">
                                                <h6 class="fw-bold text-primary mb-2">{{ $bCol }}</h6>
                                                @forelse ($colNotes as $cNote)
                                                    <div class="p-2 rounded bg-white border small mb-2">{{ $cNote['text'] ?? '' }}</div>
                                                @empty
                                                    <div class="p-2 rounded bg-white border small mb-2">{{ $icfg['prompt'] ?? 'Post ideas and reflections for ' . $bCol }}</div>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($actType === 'forum')
                                <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <h6 class="fw-bold mb-1">Class Discussion &amp; Q&amp;A Prompt</h6>
                                        <p class="small text-muted mb-0">{{ $icfg['prompt'] ?? ($lesson->description ?: 'Join classmates and instructors in the course discussion forum.') }}</p>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-primary" onclick="if(typeof switchTab==='function'){switchTab('forum');}">
                                        <i class="fas fa-comments me-1"></i> Open Course Forum
                                    </button>
                                </div>
                            @else
                                <p class="mb-0 text-dark">{{ $icfg['prompt'] ?? $lesson->description ?? 'Interactive learning module.' }}</p>
                            @endif
                        </div>
                    </div>
                @elseif ($videoData && ($videoData['is_moodle'] ?? false))
                    <div class="card border-0 shadow-sm mb-4 overflow-hidden" style="border-radius:16px;">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-3 px-4"
                             style="background: linear-gradient(135deg, #013BA6 0%, #228DDD 100%); color: #fff; border-bottom: 3px solid #F4ED2D;">
                            <div class="d-flex align-items-center gap-2">
                                <span style="background:rgba(255,255,255,0.18);padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;letter-spacing:0.04em;">
                                    <i class="fas fa-puzzle-piece me-1"></i> INTERACTIVE LEARNING LAB
                                </span>
                                <h5 class="mb-0 text-white fw-bold" style="font-size:16px;">{{ $lesson->title }}</h5>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                @if (!empty($videoData['moodle_completed_at']))
                                    <span style="background:rgba(16,185,129,0.22);border:1px solid rgba(16,185,129,0.55);color:#d1fae5;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;">
                                        <i class="fas fa-check-circle me-1"></i> Completed {{ $videoData['moodle_score'] !== null ? '· Score: ' . $videoData['moodle_score'] . '%' : '' }}
                                    </span>
                                @endif
                                <button type="button" id="btnSyncMoodleCompletion"
                                    data-sync-url="{{ route('student.courses.lesson.moodle_sync', ['courseId' => ($course->id ?? $lesson->topic->course_id), 'lessonId' => $lesson->id]) }}"
                                    onclick="(async function(btn){btn.disabled=true;try{const r=await fetch(btn.dataset.syncUrl,{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify({completed:true})});const d=await r.json();if(d.success){btn.innerHTML='<i class=\'fas fa-check me-1\'></i> Completed';if(typeof window.refreshCourseSidebar==='function'){window.refreshCourseSidebar();}}else{btn.disabled=false;}}catch(e){btn.disabled=false;}})(this)"
                                    class="btn btn-sm fw-bold" style="background:#F4ED2D;color:#013BA6;">
                                    <i class="fas fa-check-double me-1"></i> Save Progress
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0 bg-white">
                            @if (!empty($videoData['moodle_launch_url']))
                                <iframe src="{{ $videoData['moodle_launch_url'] }}"
                                        title="{{ $lesson->title }}"
                                        style="width:100%;height:560px;border:0;display:block;"
                                        allow="fullscreen; autoplay; microphone; camera"></iframe>
                            @else
                                <div class="p-4 text-muted small">Interactive activity content will appear here once published.</div>
                            @endif
                        </div>
                    </div>
                @elseif ($lesson->is_live || ($lesson->video_type ?? '') === 'live')
                    <div class="card border-0 shadow-sm mb-4 p-4" style="border-radius:16px;background:rgba(229,62,62,0.06);border:1px dashed #e53e3e !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div style="width:44px;height:44px;border-radius:12px;background:#e53e3e;color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.1rem;">
                                <i class="fas fa-broadcast-tower"></i>
                            </div>
                            <div>
                                <h5 class="mb-1 fw-bold text-dark">Live Classroom Session</h5>
                                <p class="mb-0 text-muted small">The live session schedule for this lesson has not been linked yet. Check <a href="{{ route('student.live-classes.index') }}" class="fw-semibold">Live Classes</a> or wait for your instructor to start the broadcast.</p>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- Native SCLMS Video Card (Adaptive HLS Vault + Direct Sovereign Stream) --}}
                    @if ($videoData && !empty($videoData['url']))
                        <div class="lmsout-player-card rounded-4 overflow-hidden shadow-sm border-0 mb-2" style="background:#0f172a;">
                            <div class="d-flex align-items-center justify-content-between px-3 py-2 flex-wrap gap-2" style="background: linear-gradient(135deg, #013BA6 0%, #0f172a 100%); color:#fff; border-bottom:2px solid #F4ED2D;">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge" style="background:#F4ED2D;color:#013BA6;font-weight:700;font-size:11px;">SCLMS PLAYER</span>
                                    <span class="small fw-semibold text-white">{{ $lesson->title }}</span>
                                </div>
                                <span class="badge {{ !empty($videoData['is_hls']) ? 'bg-success' : 'bg-primary' }}" style="font-size:11px;">
                                    <i class="fas fa-shield-alt me-1"></i>
                                    {{ !empty($videoData['is_hls']) ? 'OUT Adaptive HLS (' . (!empty($videoData['hls_renditions']) ? implode('/', $videoData['hls_renditions']) : '360p/480p/720p') . ')' : ($videoData['source_label'] ?? 'OUT Protected Stream') }}
                                </span>
                            </div>
                            <div id="video-player-container">
                                <video id="lesson-video-player" class="video-js vjs-default-skin vjs-big-play-centered w-100" controls preload="auto" playsinline webkit-playsinline x5-playsinline="true" x5-video-player-type="h5"
                                    data-setup='{"playsinline":true,"nativeControlsForTouch":false}'>
                                    <source src="{{ $videoData['url'] }}" type="{{ $videoData['mime_type'] ?? 'video/mp4' }}">
                                </video>
                            </div>
                        </div>
                    @endif
                @endif

                @if ($videoData && empty($videoData['is_moodle']) && !empty($videoData['url']))
                    <!-- SCLMS Native Video Player Controls Bar -->
                    <div class="lmsout-video-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 mb-3 px-3 py-2 rounded-3" style="background:#0f172a;color:#f8fafc;font-size:13px;">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="text-white-50 small fw-semibold"><i class="fas fa-sliders-h me-1"></i> SCLMS Controls:</span>
                            <button type="button" class="btn btn-sm btn-outline-light py-1 px-2" style="font-size:12px;" onclick="window.lmsoutVideoSeek && window.lmsoutVideoSeek(-10)" title="Rewind 10s">
                                <i class="fas fa-undo-alt"></i> -10s
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-light py-1 px-2" style="font-size:12px;" onclick="window.lmsoutVideoSeek && window.lmsoutVideoSeek(10)" title="Forward 10s">
                                <i class="fas fa-redo-alt"></i> +10s
                            </button>
                            <div class="d-inline-flex align-items-center gap-1 ms-1">
                                <label for="lmsout-speed-select" class="text-white-50 small mb-0">Speed:</label>
                                <select id="lmsout-speed-select" class="form-select form-select-sm bg-dark text-white border-secondary py-0 px-2" style="width:auto;font-size:12px;height:26px;" onchange="window.lmsoutSetVideoSpeed && window.lmsoutSetVideoSpeed(this.value)">
                                    <option value="0.5">0.5x</option>
                                    <option value="0.75">0.75x</option>
                                    <option value="1" selected>1.0x (Normal)</option>
                                    <option value="1.25">1.25x</option>
                                    <option value="1.5">1.5x</option>
                                    <option value="2">2.0x</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge {{ !empty($videoData['is_hls']) ? 'bg-success' : 'bg-primary' }}" style="font-size:11px;">
                                <i class="fas fa-shield-alt me-1"></i>
                                @if (!empty($videoData['is_hls']))
                                    OUT Adaptive HLS ({{ !empty($videoData['hls_renditions']) ? implode('/', $videoData['hls_renditions']) : '360p/480p/720p' }})
                                @else
                                    OUT Protected Stream
                                @endif
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-light py-1 px-2" style="font-size:12px;" onclick="window.lmsoutTogglePiP && window.lmsoutTogglePiP()" title="Picture-in-Picture">
                                <i class="fas fa-clone me-1"></i> PiP
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-light py-1 px-2" style="font-size:12px;" onclick="window.lmsoutToggleTheater && window.lmsoutToggleTheater()" title="Toggle Theater Mode (T)">
                                <i class="fas fa-expand-alt me-1"></i> Theater Mode
                            </button>
                        </div>
                    </div>
                @endif

                @if ($lesson->content_text)
                    <div class="description-content mt-4 p-4 rounded-3 bg-white border">
                        <h3 class="mb-3">{{ __('Lesson Content & Reading Notes') }}</h3>
                        <div class="lesson-rich-content table-responsive">{!! $lesson->content_text !!}</div>
                    </div>
                    <style>
                        .lesson-rich-content table { width: 100%; border-collapse: collapse; margin: 12px 0; }
                        .lesson-rich-content th, .lesson-rich-content td { border: 1px solid #dee2e6; padding: 8px 12px; }
                        .lesson-rich-content thead th { background: #f8fafc; font-weight: 700; }
                    </style>
                @endif

                @if ($lesson->description)
                    <div class="description-content mt-4">
                        <h3 class="mb-3">{{ __('student.description') }}</h3>
                        <div class="lesson-description-content">{!! $lesson->description !!}</div>
                    </div>
                @endif

                @if (($lesson->attachments && $lesson->attachments->isNotEmpty()) || !empty($lesson->attachment_path))
                    <div class="mt-4 p-3 rounded-3 border bg-light">
                        <h5 class="h6 fw-bold mb-2"><i class="fas fa-paperclip me-2 text-primary"></i>{{ __('Course Files & Study Materials') }}</h5>
                        <div class="d-flex flex-column gap-2">
                            @foreach ($lesson->attachments ?? [] as $att)
                                <a href="{{ app(\App\Services\RustFsMediaService::class)->attachmentDownloadUrl($att) }}"
                                   target="_blank" rel="noopener"
                                   class="d-flex align-items-center justify-content-between p-2 rounded bg-white border text-decoration-none text-dark">
                                    <span class="small fw-semibold"><i class="fas fa-file-download me-2 text-primary"></i>{{ $att->title }} <span class="text-muted fw-normal">({{ $att->original_filename }})</span></span>
                                    <span class="badge bg-primary-subtle text-primary">{{ $att->file_size > 0 ? number_format($att->file_size / 1024, 1) . ' KB' : 'Download' }}</span>
                                </a>
                            @endforeach
                            @if (!empty($lesson->attachment_path))
                                <a href="{{ url('/api/video/stream?disk=' . urlencode($lesson->storage_disk ?: 'public') . '&path=' . urlencode(ltrim($lesson->attachment_path, '/'))) }}"
                                   target="_blank" rel="noopener"
                                   class="d-flex align-items-center justify-content-between p-2 rounded bg-white border text-decoration-none text-dark">
                                    <span class="small fw-semibold"><i class="fas fa-file-download me-2 text-primary"></i>{{ $lesson->attachment_name ?: basename($lesson->attachment_path) }}</span>
                                    <span class="badge bg-primary-subtle text-primary">{{ strtoupper($lesson->attachment_type ?: 'FILE') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="lesson-actions mt-4">
                    <button id="mark-complete-btn" class="theme-btn style-2" data-lesson-id="{{ $lesson->id }}"
                        data-course-id="{{ $lesson->topic->course_id }}"
                        {!! $progress && $progress->is_completed ? 'disabled style="opacity: 0.6; cursor: not-allowed;"' : '' !!}>
                        @if ($progress && $progress->is_completed)
                            {{ __('student.completed_status') }} <i class="fas fa-check-circle"></i>
                        @else
                            {{ __('student.mark_as_complete') }} <i class="fas fa-check"></i>
                        @endif
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
