@extends('layouts.admin')

@section('title', 'Sovereign Vault & Moodle Bridge')

@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.settings.index') }}">Settings</a></div>
        <div class="breadcrumb-item active">Sovereign Vault &amp; Moodle</div>
    </div>
@endsection

@section('main-content')
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4><i class="fas fa-database mr-2 text-primary"></i> OUT Sovereign Object Vault (RustFS) &amp; OUT Moodle Bridge</h4>
                    <div class="d-flex align-items-center gap-2">
                        @if (!empty($rustfsSettings['console_url']))
                            <a href="{{ $rustfsSettings['console_url'] }}" target="_blank" rel="noopener" class="btn btn-outline-primary mr-2">
                                <i class="fas fa-external-link-alt mr-1"></i> Open Vault Console
                            </a>
                        @endif
                        <a href="{{ route('admin.settings.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Settings
                        </a>
                    </div>
                </div>

                <form action="{{ route('admin.settings.ecosystem.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="card-body">
                        <div class="alert alert-light border-left border-primary mb-4" style="border-left-width: 4px !important;">
                            <strong>Docker Bridge Topology (<code>out-bridge</code>):</strong>
                            Internal container-to-container transfers run over <code>http://out-rustfs:9000</code> and <code>http://out-edge</code> at internal network speed without traversing external video clouds.
                        </div>

                        {{-- OUT RustFS Configuration --}}
                        <div class="card border mb-4">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-hdd text-primary mr-2"></i> OUT RustFS S3 Object Vault &amp; FFmpeg HLS</h5>
                                <div class="d-flex align-items-center">
                                    <button type="button" id="btnTestRustFs" class="btn btn-sm btn-outline-info mr-2">
                                        <i class="fas fa-plug mr-1"></i> Test RustFS &amp; Buckets
                                    </button>
                                    <button type="button" id="btnBootstrapBuckets" class="btn btn-sm btn-outline-primary mr-3">
                                        <i class="fas fa-lock mr-1"></i> Enforce 4 Private Buckets
                                    </button>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="rustfs_enabled" name="rustfs_enabled" value="1"
                                            {{ old('rustfs_enabled', $rustfsSettings['enabled']) ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="rustfs_enabled">Enabled</label>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div id="rustfsTestResult" class="d-none mb-3"></div>

                                <div class="form-row">
                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">Internal S3 Endpoint (Docker Bridge)</label>
                                        <input type="url" name="rustfs_endpoint" class="form-control" required
                                            value="{{ old('rustfs_endpoint', $rustfsSettings['endpoint']) }}"
                                            placeholder="{{ config('out_ecosystem.rustfs.endpoint') }}">
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">Public Vault URL (Signed / Edge Proxy)</label>
                                        <input type="url" name="rustfs_public_url" class="form-control"
                                            value="{{ old('rustfs_public_url', $rustfsSettings['public_url']) }}"
                                            placeholder="{{ config('out_ecosystem.rustfs.public_url') }}">
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">OUT Vault Console URL</label>
                                        <input type="url" name="rustfs_console_url" class="form-control"
                                            value="{{ old('rustfs_console_url', $rustfsSettings['console_url']) }}"
                                            placeholder="{{ config('out_ecosystem.rustfs.console_url') ?: config('app.url') }}">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">S3 Region</label>
                                        <input type="text" name="rustfs_region" class="form-control" required
                                            value="{{ old('rustfs_region', $rustfsSettings['region']) }}" placeholder="af-east-tz-1">
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">RustFS Access Key</label>
                                        <input type="text" name="rustfs_access_key" class="form-control"
                                            value="{{ old('rustfs_access_key', $rustfsSettings['access_key']) }}" placeholder="outvaultadmin">
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">RustFS Secret Key</label>
                                        <input type="password" name="rustfs_secret_key" class="form-control"
                                            placeholder="{{ !empty($rustfsSettings['secret_key']) ? '•••••••• (Saved — enter new value to rotate)' : 'Enter RustFS secret key' }}">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-3">
                                        <label class="font-weight-bold">Raw Media Bucket</label>
                                        <input type="text" name="rustfs_media_bucket" class="form-control" required
                                            value="{{ old('rustfs_media_bucket', $rustfsSettings['media_bucket']) }}">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label class="font-weight-bold">Adaptive HLS Bucket</label>
                                        <input type="text" name="rustfs_hls_bucket" class="form-control" required
                                            value="{{ old('rustfs_hls_bucket', $rustfsSettings['hls_bucket']) }}">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label class="font-weight-bold">Moodle Objects Bucket</label>
                                        <input type="text" name="rustfs_moodle_bucket" class="form-control" required
                                            value="{{ old('rustfs_moodle_bucket', $rustfsSettings['moodle_bucket']) }}">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label class="font-weight-bold">System Backups Bucket</label>
                                        <input type="text" name="rustfs_backup_bucket" class="form-control" required
                                            value="{{ old('rustfs_backup_bucket', $rustfsSettings['backup_bucket']) }}">
                                    </div>
                                </div>

                                <div class="form-row align-items-center mt-2">
                                    <div class="form-group col-md-4 mb-0">
                                        <label class="font-weight-bold">FFmpeg Binary Path</label>
                                        <input type="text" name="rustfs_ffmpeg_binary" class="form-control"
                                            value="{{ old('rustfs_ffmpeg_binary', $rustfsSettings['ffmpeg_binary']) }}" placeholder="/usr/bin/ffmpeg">
                                    </div>
                                    <div class="form-group col-md-4 mb-0 pt-3">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="rustfs_use_path_style" name="rustfs_use_path_style" value="1"
                                                {{ old('rustfs_use_path_style', $rustfsSettings['use_path_style']) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="rustfs_use_path_style">Use S3 Path-Style Addressing</label>
                                        </div>
                                    </div>
                                    <div class="form-group col-md-4 mb-0 pt-3">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="rustfs_auto_transcode_hls" name="rustfs_auto_transcode_hls" value="1"
                                                {{ old('rustfs_auto_transcode_hls', $rustfsSettings['auto_transcode_hls']) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="rustfs_auto_transcode_hls">Auto-Transcode Uploads to HLS (360p/480p/720p)</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- OUT Moodle Bridge Configuration --}}
                        <div class="card border">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-graduation-cap text-primary mr-2"></i> OUT Moodle OER, SCORM/H5P &amp; Signed SSO Bridge</h5>
                                <div class="d-flex align-items-center">
                                    <button type="button" id="btnTestMoodle" class="btn btn-sm btn-outline-info mr-2">
                                        <i class="fas fa-plug mr-1"></i> Test Moodle Bridge
                                    </button>
                                    <button type="button" id="btnSyncAllEngine" class="btn btn-sm btn-outline-success mr-3">
                                        <i class="fas fa-sync-alt mr-1"></i> Sync All Courses &amp; Banks
                                    </button>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="moodle_enabled" name="moodle_enabled" value="1"
                                            {{ old('moodle_enabled', $moodleSettings['enabled']) ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="moodle_enabled">Enabled</label>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div id="moodleTestResult" class="d-none mb-3"></div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label class="font-weight-bold">Public Moodle URL (<code>MOODLE_WWWROOT</code>)</label>
                                        <input type="url" name="moodle_wwwroot" class="form-control" required
                                            value="{{ old('moodle_wwwroot', $moodleSettings['wwwroot']) }}"
                                            placeholder="{{ config('out_ecosystem.moodle.wwwroot') }}">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label class="font-weight-bold">Internal Bridge URL (Docker Nginx Edge)</label>
                                        <input type="url" name="moodle_internal_url" class="form-control"
                                            value="{{ old('moodle_internal_url', $moodleSettings['internal_url']) }}"
                                            placeholder="{{ config('out_ecosystem.moodle.internal_url') }}">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label class="font-weight-bold">Moodle REST Web Service Token</label>
                                        <input type="password" name="moodle_ws_token" class="form-control"
                                            placeholder="{{ !empty($moodleSettings['ws_token']) ? '•••••••• (Saved — enter new token to replace)' : 'Paste Moodle REST token' }}">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label class="font-weight-bold">Signed OUT SSO Shared Secret (<code>MOODLE_SHARED_SECRET</code>)</label>
                                        <input type="password" name="moodle_shared_secret" class="form-control"
                                            placeholder="{{ !empty($moodleSettings['shared_secret']) ? '•••••••• (Saved — enter new secret to rotate)' : 'HMAC-SHA256 secret shared with /local/outsso' }}">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6 mb-0">
                                        <label class="font-weight-bold">LTI 1.3 Client ID</label>
                                        <input type="text" name="moodle_lti_client_id" class="form-control"
                                            value="{{ old('moodle_lti_client_id', $moodleSettings['lti_client_id']) }}">
                                    </div>
                                    <div class="form-group col-md-6 mb-0">
                                        <label class="font-weight-bold">LTI 1.3 Key ID</label>
                                        <input type="text" name="moodle_lti_key_id" class="form-control"
                                            value="{{ old('moodle_lti_key_id', $moodleSettings['lti_key_id']) }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-whitesmoke text-right">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save mr-1"></i> Save Sovereign Vault &amp; Moodle Settings
                        </button>
                    </div>
                </form>
            </div>

            {{-- Academic Engine Site Administration Coverage, Installed Plugins & Future Plugin Auto-Discovery --}}
            <div class="card mt-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <h4><i class="fas fa-cubes mr-2 text-primary"></i> Academic Engine Plugins, Capabilities &amp; Site Administration API Matrix</h4>
                    <div class="d-flex flex-wrap align-items-center">
                        <span class="badge badge-info mr-2">Question Banks: {{ $questionBanksCount ?? 0 }} ({{ $questionItemsCount ?? 0 }} items)</span>
                        <span class="badge badge-success mr-2">H5P Libraries: {{ $moodleInventory['features']['h5p_libraries'] ?? 0 }}</span>
                        <span class="badge badge-primary mr-2">WS Functions: {{ count($moodleInventory['ws_functions'] ?? []) }}</span>
                        @if (!empty($moodleSettings['wwwroot']))
                            <a href="{{ $moodleSettings['wwwroot'] }}/admin/search.php" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                                <i class="fas fa-tools mr-1"></i> SuperAdmin Engine Console (:8089)
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="alert alert-light border small mb-3">
                        <strong>Upgrade-Safe Plugin Architecture:</strong>
                        All custom SSO, course provisioning, question bank XML import, Content Bank listing, and live plugin inventory run via <code>/local/outsso/</code> Web Services (<code>lmsout_unified_bridge</code>). Any new Moodle plugin installed in the future is automatically discovered via <code>GET /api/ecosystem/moodle/inventory</code> and callable via <code>POST /api/ecosystem/moodle/call</code>.
                    </div>
                    @if (!($moodleInventory['ok'] ?? false) && !empty($moodleInventory['reason']))
                        <div class="alert alert-warning small mb-3">
                            <strong><i class="fas fa-exclamation-triangle mr-1"></i> Moodle Inventory Diagnostic:</strong>
                            {{ $moodleInventory['reason'] }}
                        </div>
                    @endif

                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Site Administration / Capability Area</th>
                                    <th>OUT SCLMS Unified API</th>
                                    <th>SuperAdmin Engine Path</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (($moodleInventory['site_admin_matrix'] ?? []) as $row)
                                    <tr>
                                        <td><strong>{{ $row['area'] }}</strong></td>
                                        <td><code>{{ $row['api_endpoint'] }}</code></td>
                                        <td><a href="{{ $row['moodle_path'] }}" target="_blank" rel="noopener" class="small">{{ $row['moodle_path'] }}</a></td>
                                        <td>
                                            <span class="badge {{ !empty($row['active']) ? 'badge-success' : 'badge-warning' }}">
                                                {{ !empty($row['active']) ? 'ACTIVE' : 'PENDING' }}
                                            </span>
                                        </td>
                                        <td class="small text-muted">{{ $row['notes'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if (!empty($moodleInventory['plugins']))
                        @php
                            $nonCoreOrKeyPlugins = collect($moodleInventory['plugins'])->filter(fn ($p) => ($p['is_standard'] ?? 1) === 0 || in_array($p['type'] ?? '', ['qtype', 'aiprovider'], true) || in_array($p['component'] ?? '', ['tool_objectfs', 'mod_h5pactivity', 'mod_quiz', 'mod_assign', 'local_outsso'], true))->values();
                        @endphp
                        <h6 class="font-weight-bold mb-2"><i class="fas fa-puzzle-piece mr-1 text-primary"></i> Key &amp; Add-on Plugins Discovered ({{ $nonCoreOrKeyPlugins->count() }} shown / {{ count($moodleInventory['plugins']) }} total)</h6>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            @foreach ($nonCoreOrKeyPlugins as $pl)
                                <span class="badge {{ ($pl['is_standard'] ?? 1) === 0 ? 'badge-primary' : 'badge-light border text-dark' }}">
                                    {{ $pl['component'] }} @if(!empty($pl['release'])) ({{ $pl['release'] }}) @endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Background Worker, FFmpeg HLS Queue & Scheduler Console --}}
            <div class="card mt-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <h4><i class="fas fa-film mr-2 text-primary"></i> Background Media Transcoder (<code>lmsout-worker</code>) &amp; Scheduler</h4>
                    <div class="d-flex flex-wrap align-items-center">
                        <span class="badge badge-success mr-2">HLS Ready: {{ $hlsCounts['ready'] ?? 0 }}</span>
                        <span class="badge badge-warning mr-2">Queued / Processing: {{ $hlsCounts['processing'] ?? 0 }}</span>
                        <span class="badge badge-danger mr-2">Failed: {{ $hlsCounts['failed'] ?? 0 }}</span>
                        <span class="badge badge-primary">OUT Moodle Units: {{ $moodleLessonsCount ?? 0 }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center bg-light p-3 rounded mb-3">
                        <div class="small text-muted mb-2 mb-md-0">
                            <strong>Scheduled Automations (<code>schedule:work</code>):</strong>
                            Live Class Alerts (5m) &bull; Overdue Installments (Daily 08:00) &bull; Certificate-Ready Tutor Alerts (Hourly) &bull; RustFS DB Vault Backup (Daily 02:30)
                        </div>
                        <div class="d-flex flex-wrap">
                            <button type="button" class="btn btn-sm btn-outline-primary mr-2 js-run-scheduler" data-task="installments">
                                <i class="fas fa-file-invoice-dollar mr-1"></i> Run Installment Reminders
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success mr-2 js-run-scheduler" data-task="certificates">
                                <i class="fas fa-certificate mr-1"></i> Run Certificate Alerts
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark js-run-scheduler" data-task="backup_vault">
                                <i class="fas fa-cloud-upload-alt mr-1"></i> Backup DB to RustFS
                            </button>
                        </div>
                    </div>

                    <div id="schedulerRunResult" class="d-none mb-3"></div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Lesson</th>
                                    <th>Course</th>
                                    <th>Disk</th>
                                    <th>HLS Status</th>
                                    <th>Renditions</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($hlsLessons ?? [] as $hlsLesson)
                                    @php
                                        $status = $hlsLesson->hls_status ?: 'raw';
                                        $badge = match ($status) {
                                            'ready' => 'badge-success',
                                            'processing', 'pending' => 'badge-warning',
                                            'failed' => 'badge-danger',
                                            default => 'badge-secondary',
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $hlsLesson->title }}</strong>
                                            @if ($hlsLesson->hls_error)
                                                <div class="small text-danger">{{ \Illuminate\Support\Str::limit($hlsLesson->hls_error, 80) }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $hlsLesson->topic?->course?->title ?? '-' }}</td>
                                        <td><code>{{ $hlsLesson->storage_disk ?: 'public' }}</code></td>
                                        <td><span class="badge {{ $badge }}" id="hls-badge-{{ $hlsLesson->id }}">{{ strtoupper($status) }}</span></td>
                                        <td>
                                            @if (!empty($hlsLesson->hls_renditions))
                                                @foreach ($hlsLesson->hls_renditions as $res)
                                                    <span class="badge badge-light border">{{ $res }}</span>
                                                @endforeach
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @if ($hlsLesson->video_path)
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-primary js-retranscode"
                                                    data-lesson-id="{{ $hlsLesson->id }}"
                                                    data-url="{{ route('admin.settings.ecosystem.retranscode', $hlsLesson) }}">
                                                    <i class="fas fa-sync-alt mr-1"></i> Re-queue HLS
                                                </button>
                                            @else
                                                <span class="text-muted small">No file</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">No sovereign video uploads recorded yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const csrf = '{{ csrf_token() }}';

        function renderProbe(containerId, ok, html) {
            const el = document.getElementById(containerId);
            if (!el) return;
            el.className = 'alert ' + (ok ? 'alert-success' : 'alert-warning') + ' mb-3';
            el.innerHTML = html;
        }

        document.getElementById('btnTestRustFs')?.addEventListener('click', async function () {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Probing...';
            try {
                const res = await fetch('{{ route('admin.settings.ecosystem.test_rustfs') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                const data = await res.json();
                let bucketsHtml = '';
                if (data.buckets) {
                    bucketsHtml = '<ul class="mb-0 mt-1 small">' + Object.entries(data.buckets).map(([k, v]) =>
                        `<li><strong>${v.bucket}</strong>: ${v.accessible ? 'Accessible (' + (v.sample_objects ?? 0) + ' root keys)' : 'Unavailable (' + (v.error || 'check key/endpoint') + ')'}</li>`
                    ).join('') + '</ul>';
                }
                renderProbe('rustfsTestResult', !!data.ok, `<strong>${data.ok ? 'Connected' : 'Check Failed'}:</strong> ${data.message || ''}${bucketsHtml}`);
            } catch (e) {
                renderProbe('rustfsTestResult', false, 'Request error: ' + e.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-plug mr-1"></i> Test RustFS &amp; Buckets';
            }
        });

        document.getElementById('btnTestMoodle')?.addEventListener('click', async function () {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Probing...';
            try {
                const res = await fetch('{{ route('admin.settings.ecosystem.test_moodle') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                const data = await res.json();
                const details = data.site_name ? ` — Site: <strong>${data.site_name}</strong> (Moodle ${data.release || ''})` : '';
                renderProbe('moodleTestResult', !!data.ok, `<strong>${data.ok ? 'Connected' : 'Check Failed'}:</strong> ${data.message || ''}${details}`);
            } catch (e) {
                renderProbe('moodleTestResult', false, 'Request error: ' + e.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-plug mr-1"></i> Test Moodle Bridge';
            }
        });

        document.getElementById('btnSyncAllEngine')?.addEventListener('click', async function () {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Syncing...';
            try {
                const res = await fetch('{{ route('admin.settings.ecosystem.sync_all_engine') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                const rawText = await res.text();
                let data = {};
                try {
                    data = JSON.parse(rawText);
                } catch (_) {
                    renderProbe('moodleTestResult', false, `<strong>Sync Failed (HTTP ${res.status}):</strong> ${rawText.replace(/<[^>]*>/g, ' ').trim().slice(0, 240) || 'Gateway timeout or non-JSON response.'}`);
                    return;
                }
                const errText = data.message || (Array.isArray(data.errors) && data.errors.length ? data.errors.join('; ') : `HTTP ${res.status} — Check OUT Moodle Web Services.`);
                renderProbe(
                    'moodleTestResult',
                    !!data.ok,
                    data.ok
                        ? `<strong>Full Engine Sync Complete:</strong> Categories: ${data.categories || 0}, Courses: ${data.courses || 0}, Curriculum: ${data.structures || 0}, Enrolments: ${data.enrolments || 0}, Question Banks: ${data.question_banks || 0}${Array.isArray(data.errors) && data.errors.length ? '<br><small class="text-warning">Notes: ' + data.errors.join('; ') + '</small>' : ''}`
                        : `<strong>Sync Failed:</strong> ${errText}`
                );
            } catch (e) {
                renderProbe('moodleTestResult', false, 'Sync error: ' + e.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-sync-alt mr-1"></i> Sync All Courses &amp; Banks';
            }
        });

        document.getElementById('btnBootstrapBuckets')?.addEventListener('click', async function () {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Securing...';
            try {
                const res = await fetch('{{ route('admin.settings.ecosystem.bootstrap_buckets') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                const data = await res.json();
                let bucketsHtml = '';
                if (data.buckets) {
                    bucketsHtml = '<ul class="mb-0 mt-1 small">' + Object.entries(data.buckets).map(([k, v]) =>
                        `<li><strong>${v.bucket}</strong>: ${v.status}${v.error ? ' (' + v.error + ')' : ' (private policy enforced)'}</li>`
                    ).join('') + '</ul>';
                }
                renderProbe('rustfsTestResult', !!data.ok, `<strong>${data.ok ? 'Private Buckets Enforced' : 'Check Failed'}:</strong> ${data.message || ''}${bucketsHtml}`);
            } catch (e) {
                renderProbe('rustfsTestResult', false, 'Request error: ' + e.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-lock mr-1"></i> Enforce 4 Private Buckets';
            }
        });

        document.querySelectorAll('.js-run-scheduler').forEach((btn) => {
            btn.addEventListener('click', async function () {
                const task = this.dataset.task;
                const orig = this.innerHTML;
                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Running...';
                try {
                    const res = await fetch('{{ route('admin.settings.ecosystem.run_scheduler') }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ task })
                    });
                    const data = await res.json();
                    renderProbe('schedulerRunResult', !!data.ok, data.message || 'Scheduler executed.');
                } catch (e) {
                    renderProbe('schedulerRunResult', false, 'Scheduler error: ' + e.message);
                } finally {
                    this.disabled = false;
                    this.innerHTML = orig;
                }
            });
        });

        document.querySelectorAll('.js-retranscode').forEach((btn) => {
            btn.addEventListener('click', async function () {
                const url = this.dataset.url;
                const id = this.dataset.lessonId;
                this.disabled = true;
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    const badge = document.getElementById('hls-badge-' + id);
                    if (badge && data.success) {
                        badge.className = 'badge badge-warning';
                        badge.textContent = 'PENDING';
                    }
                    renderProbe('schedulerRunResult', !!data.success, data.message || 'Queued.');
                } catch (e) {
                    renderProbe('schedulerRunResult', false, 'Queue error: ' + e.message);
                } finally {
                    this.disabled = false;
                }
            });
        });
    })();
</script>
@endpush
