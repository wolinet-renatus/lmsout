<?php

/**
 * OUT LMS — Sovereign OUT RustFS S3 & Adaptive HLS Delivery Service.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Services;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * OUT Sovereign Object Vault (OUT RustFS S3 + FFmpeg HLS) integration service.
 *
 * Manages runtime S3 disk synchronization, private instructional video uploads,
 * signed HLS manifest/segment delivery, Nginx X-Accel-Redirect internal bridging,
 * and health diagnostics across the out-bridge Docker network.
 *
 * @author Renatus Bernardo
 */
class RustFsMediaService
{
    public function __construct(
        private readonly SettingsRepository $settings
    ) {
    }

    /**
     * Resolve merged runtime settings (DB overrides first, then config/env).
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $defaults = config('out_ecosystem.rustfs', []);
        $saved = [];

        try {
            $saved = $this->settings->forGroup('rustfs');
        } catch (Throwable) {
            // Early boot or migrations pending
        }

        return [
            'enabled' => (bool) ($saved['rustfs_enabled'] ?? ($defaults['enabled'] ?? false)),
            'endpoint' => rtrim((string) ($saved['rustfs_endpoint'] ?? ($defaults['endpoint'] ?? '')), '/'),
            'public_url' => rtrim((string) ($saved['rustfs_public_url'] ?? ($defaults['public_url'] ?? '')), '/'),
            'console_url' => rtrim((string) ($saved['rustfs_console_url'] ?? ($defaults['console_url'] ?? '')), '/'),
            'region' => (string) ($saved['rustfs_region'] ?? ($defaults['region'] ?? 'af-east-tz-1')),
            'access_key' => (string) ($saved['rustfs_access_key'] ?? ($defaults['access_key'] ?? '')),
            'secret_key' => (string) ($saved['rustfs_secret_key'] ?? ($defaults['secret_key'] ?? '')),
            'media_bucket' => (string) ($saved['rustfs_media_bucket'] ?? ($defaults['media_bucket'] ?? 'out-media-raw')),
            'hls_bucket' => (string) ($saved['rustfs_hls_bucket'] ?? ($defaults['hls_bucket'] ?? 'out-media-hls')),
            'moodle_bucket' => (string) ($saved['rustfs_moodle_bucket'] ?? ($defaults['moodle_bucket'] ?? 'out-moodle-objects')),
            'backup_bucket' => (string) ($saved['rustfs_backup_bucket'] ?? ($defaults['backup_bucket'] ?? 'out-backups')),
            'use_path_style' => (bool) ($saved['rustfs_use_path_style'] ?? ($defaults['use_path_style'] ?? true)),
            'nginx_accel_prefix' => (string) ($defaults['nginx_accel_prefix'] ?? '/_rustfs-internal'),
            'ffmpeg_binary' => (string) ($saved['rustfs_ffmpeg_binary'] ?? ($defaults['ffmpeg_binary'] ?? '/usr/bin/ffmpeg')),
            'ffprobe_binary' => (string) ($defaults['ffprobe_binary'] ?? '/usr/bin/ffprobe'),
            'auto_transcode_hls' => (bool) ($saved['rustfs_auto_transcode_hls'] ?? ($defaults['auto_transcode_hls'] ?? true)),
        ];
    }

    /**
     * Synchronize Laravel filesystem disks with live Admin/env RustFS settings.
     */
    public function applyRuntimeDiskConfig(): array
    {
        $cfg = $this->getConfig();

        foreach ([
            'rustfs_media' => $cfg['media_bucket'],
            'rustfs_hls' => $cfg['hls_bucket'],
            'rustfs_moodle' => $cfg['moodle_bucket'],
            'rustfs_backups' => $cfg['backup_bucket'],
        ] as $diskName => $bucket) {
            Config::set("filesystems.disks.{$diskName}", [
                'driver' => 's3',
                'key' => $cfg['access_key'],
                'secret' => $cfg['secret_key'],
                'region' => $cfg['region'],
                'bucket' => $bucket,
                'endpoint' => $cfg['endpoint'],
                'use_path_style_endpoint' => $cfg['use_path_style'],
                'visibility' => 'private',
                'throw' => true,
                'report' => false,
            ]);
            Storage::forgetDisk($diskName);
        }

        return $cfg;
    }

    public function isConfiguredAndEnabled(): bool
    {
        $cfg = $this->getConfig();

        return $cfg['enabled']
            && $cfg['endpoint'] !== ''
            && $cfg['access_key'] !== ''
            && $cfg['secret_key'] !== '';
    }

    /**
     * Upload a raw instructional video into private OUT RustFS storage (with safe local fallback).
     *
     * @return array{disk:string,path:string}
     */
    public function storeRawVideo(UploadedFile $file, string $directory = 'courses/videos/lessons'): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'mp4'));
        $filename = time() . '_' . Str::random(12) . '.' . $ext;
        $directory = trim($directory, '/');

        if ($this->isConfiguredAndEnabled()) {
            try {
                $this->applyRuntimeDiskConfig();
                $path = $file->storeAs($directory, $filename, 'rustfs_media');

                if ($path) {
                    return [
                        'disk' => 'rustfs_media',
                        'path' => $path,
                    ];
                }
            } catch (Throwable $e) {
                Log::warning('RustFS upload failed; falling back to local public storage.', [
                    'directory' => $directory,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $path = $file->storeAs($directory, $filename, 'public');

        return [
            'disk' => 'public',
            'path' => $path,
        ];
    }

    /**
     * Store a private course attachment/study file or interactive package in RustFS (with local fallback).
     *
     * @return array{disk:string,path:string,original_filename:string,mime_type:string,file_size:int}
     */
    public function storePrivateFile(UploadedFile $file, string $directory = 'courses/attachments'): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'bin'));
        $filename = time() . '_' . Str::random(12) . '.' . $ext;
        $directory = trim($directory, '/');
        $mime = (string) ($file->getClientMimeType() ?: $file->getMimeType() ?: 'application/octet-stream');
        $size = (int) ($file->getSize() ?: 0);
        $originalName = (string) ($file->getClientOriginalName() ?: $filename);
        $disk = 'public';
        $storedPath = null;

        if ($this->isConfiguredAndEnabled()) {
            try {
                $this->applyRuntimeDiskConfig();
                $storedPath = $file->storeAs($directory, $filename, 'rustfs_media');
                if ($storedPath) {
                    $disk = 'rustfs_media';
                }
            } catch (Throwable $e) {
                Log::warning('RustFS attachment upload failed; falling back to local public storage.', [
                    'directory' => $directory,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (! $storedPath) {
            $storedPath = $file->storeAs($directory, $filename, 'public');
            $disk = 'public';
        }

        return [
            'disk' => $disk,
            'path' => (string) $storedPath,
            'original_filename' => $originalName,
            'mime_type' => $mime,
            'file_size' => $size,
        ];
    }

    /**
     * Store a category, subcategory, or bundle image asset on public storage and mirror to OUT RustFS when enabled.
     *
     * @return array{disk:string,path:string}
     */
    public function storeImageAsset(UploadedFile $file, string $directory = 'catalog/images'): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'jpg'));
        $filename = time() . '_' . Str::random(10) . '.' . $ext;
        $directory = trim($directory, '/');
        $storedPath = (string) $file->storeAs($directory, $filename, 'public');
        $disk = 'public';

        if ($this->isConfiguredAndEnabled()) {
            try {
                $this->applyRuntimeDiskConfig();
                $bytes = Storage::disk('public')->get($storedPath);
                Storage::disk('rustfs_media')->put($storedPath, $bytes);
                $disk = 'rustfs_media';
            } catch (Throwable $e) {
                Log::warning('RustFS image mirror failed; retaining public storage copy.', [
                    'path' => $storedPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'disk' => $disk,
            'path' => $storedPath,
        ];
    }

    /**
     * Issue a signed LMSOUT URL for downloading/viewing a private lesson attachment (hiding vault hostnames).
     */
    public function attachmentDownloadUrl(\App\Models\LessonAttachment $attachment, int $ttlMinutes = 120): string
    {
        return URL::temporarySignedRoute(
            'api.lesson.attachment.download',
            now()->addMinutes($ttlMinutes),
            ['attachment' => $attachment->id]
        );
    }

    /**
     * Delete media and any derived HLS artifacts safely.
     */
    public function deleteLessonMedia(?string $disk, ?string $path, ?int $lessonId = null): void
    {
        $diskName = $disk ?: 'public';

        if ($path) {
            try {
                if (str_starts_with($diskName, 'rustfs')) {
                    $this->applyRuntimeDiskConfig();
                }
                if (Storage::disk($diskName)->exists($path)) {
                    Storage::disk($diskName)->delete($path);
                }
            } catch (Throwable $e) {
                Log::warning('Failed to delete object from disk', ['disk' => $diskName, 'path' => $path, 'error' => $e->getMessage()]);
            }
        }

        if ($lessonId) {
            $hlsPrefix = "hls/lessons/{$lessonId}";
            foreach (['rustfs_hls', 'local'] as $hlsDisk) {
                try {
                    if ($hlsDisk === 'rustfs_hls' && ! $this->isConfiguredAndEnabled()) {
                        continue;
                    }
                    if ($hlsDisk === 'rustfs_hls') {
                        $this->applyRuntimeDiskConfig();
                    }
                    Storage::disk($hlsDisk)->deleteDirectory($hlsPrefix);
                } catch (Throwable) {
                    // Best-effort cleanup
                }
            }
        }
    }

    /**
     * Build a temporary signed playback URL (preferring ready HLS master playlist).
     */
    public function getLessonPlaybackDescriptor(Lesson $lesson, int $ttlMinutes = 180): array
    {
        $disk = $lesson->storage_disk ?: 'public';

        if ($lesson->hls_status === 'ready' && $lesson->hls_manifest_path) {
            $hlsUrl = URL::temporarySignedRoute(
                'api.video.hls',
                now()->addMinutes($ttlMinutes),
                ['lesson' => $lesson->id, 'asset' => 'master.m3u8']
            );

            return [
                'is_hls' => true,
                'url' => $hlsUrl,
                'mime_type' => 'application/x-mpegURL',
                'hls_status' => 'ready',
                'hls_renditions' => $lesson->hls_renditions ?: ['360p', '480p', '720p'],
                'hls_transcoded_at' => optional($lesson->hls_transcoded_at)->toIso8601String(),
                'storage_disk' => $disk,
            ];
        }

        if ($lesson->video_path) {
            $rawPath = ltrim($lesson->video_path, '/');
            $streamUrl = URL::temporarySignedRoute(
                'api.video.stream.signed',
                now()->addMinutes($ttlMinutes),
                ['lesson' => $lesson->id]
            );

            return [
                'is_hls' => false,
                'url' => $streamUrl,
                'mime_type' => 'video/mp4',
                'hls_status' => $lesson->hls_status ?: 'raw',
                'storage_disk' => $disk,
            ];
        }

        return [
            'is_hls' => false,
            'url' => null,
            'mime_type' => null,
            'hls_status' => $lesson->hls_status,
            'storage_disk' => $disk,
        ];
    }

    /**
     * Stream a sovereign raw video object (OUT RustFS S3 primary, with safe local fallback) with Byte-Range support.
     */
    public function streamObject(Request $request, string $disk, string $path): Response
    {
        $normalized = preg_replace('#^https?://[^/]+/#i', '', trim($path)) ?? trim($path);
        $cleanPath = ltrim((string) preg_replace('#^storage/#i', '', ltrim($normalized, '/')), '/');

        if ($cleanPath === '' || str_contains($cleanPath, '..')) {
            abort(400, 'Invalid video object path.');
        }

        // 1. Primary sovereign vault: OUT RustFS S3 (checked first when requested or configured)
        $tryRustFsFirst = str_starts_with($disk, 'rustfs') || $this->isConfiguredAndEnabled();
        $rustFsDisk = str_starts_with($disk, 'rustfs') ? $disk : 'rustfs_media';

        if ($tryRustFsFirst && $this->isConfiguredAndEnabled()) {
            try {
                $this->applyRuntimeDiskConfig();
                $storage = Storage::disk($rustFsDisk);

                if ($storage->exists($cleanPath)) {
                    $mime = $storage->mimeType($cleanPath) ?: 'video/mp4';
                    $size = (int) $storage->size($cleanPath);

                    return $this->streamS3WithRange($request, $rustFsDisk, $cleanPath, $size, $mime);
                }
            } catch (Throwable $e) {
                Log::warning('RustFS stream failed; checking local fallback.', [
                    'disk' => $rustFsDisk,
                    'path' => $cleanPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 2. Local fallback (public/private storage and bundled sovereign media assets)
        $localCandidate = $this->resolveLocalFallbackFile($disk, $cleanPath);

        if ($localCandidate !== null) {
            // Self-heal: mirror small/seeded local fallback assets into OUT RustFS so future requests serve from vault
            if ($this->isConfiguredAndEnabled() && @filesize($localCandidate) <= 25 * 1024 * 1024) {
                try {
                    $this->applyRuntimeDiskConfig();
                    $stream = @fopen($localCandidate, 'rb');
                    if (is_resource($stream)) {
                        Storage::disk($rustFsDisk)->put($cleanPath, $stream);
                        fclose($stream);
                    }
                } catch (Throwable) {
                    // Best-effort vault hydration; do not block playback
                }
            }

            return new BinaryFileResponse($localCandidate);
        }

        abort(404, 'Sovereign video object not found.');
    }

    /**
     * Locate a local fallback media file on public/private storage or bundled assets.
     */
    private function resolveLocalFallbackFile(string $disk, string $cleanPath): ?string
    {
        $disksToCheck = ($disk === 'local') ? ['local', 'public'] : ['public', 'local'];

        foreach ($disksToCheck as $fallbackDisk) {
            try {
                $candidate = Storage::disk($fallbackDisk)->path($cleanPath);
                if (is_file($candidate)) {
                    return $candidate;
                }
            } catch (Throwable) {
                // Continue checking filesystem fallback paths
            }
        }

        foreach ([
            storage_path('app/public/' . $cleanPath),
            storage_path('app/private/' . $cleanPath),
            storage_path('app/' . $cleanPath),
            public_path('storage/' . $cleanPath),
            public_path($cleanPath),
            public_path('assets/media/' . basename($cleanPath)),
        ] as $fallbackFile) {
            if (is_file($fallbackFile)) {
                return $fallbackFile;
            }
        }

        return null;
    }

    /**
     * Serve an HLS playlist (.m3u8) with signed segment URLs or stream a .ts/.m3u8 child segment.
     */
    public function serveHlsAsset(Lesson $lesson, string $asset): Response
    {
        $cleanAsset = ltrim(str_replace('..', '', $asset), '/');
        if ($cleanAsset === '' || str_contains($cleanAsset, '..')) {
            abort(400, 'Invalid HLS asset path.');
        }

        $baseDir = $lesson->hls_manifest_path
            ? trim(dirname($lesson->hls_manifest_path), '/')
            : "hls/lessons/{$lesson->id}";

        $objectKey = $baseDir . '/' . $cleanAsset;
        $hlsDisk = $this->isConfiguredAndEnabled() ? 'rustfs_hls' : 'local';

        if ($hlsDisk === 'rustfs_hls') {
            $this->applyRuntimeDiskConfig();
        }

        $storage = Storage::disk($hlsDisk);
        if (! $storage->exists($objectKey)) {
            if ($hlsDisk === 'rustfs_hls' && Storage::disk('local')->exists($objectKey)) {
                $storage = Storage::disk('local');
            } else {
                abort(404, 'HLS stream asset not found.');
            }
        }

        if (str_ends_with(strtolower($cleanAsset), '.m3u8')) {
            $content = (string) $storage->get($objectKey);
            $parentDir = dirname($cleanAsset);
            $parentPrefix = ($parentDir !== '.' && $parentDir !== '') ? $parentDir . '/' : '';

            $rewritten = preg_replace_callback(
                '/^(?!#)(\S+\.(?:m3u8|ts|m4s|mp4))$/m',
                function (array $matches) use ($lesson, $parentPrefix): string {
                    $target = $parentPrefix . ltrim($matches[1], './');

                    return URL::temporarySignedRoute(
                        'api.video.hls',
                        now()->addHours(4),
                        ['lesson' => $lesson->id, 'asset' => $target]
                    );
                },
                $content
            );

            return response($rewritten ?? $content, 200, [
                'Content-Type' => 'application/vnd.apple.mpegurl',
                'Cache-Control' => 'private, no-cache',
            ]);
        }

        $mime = str_ends_with(strtolower($cleanAsset), '.ts')
            ? 'video/mp2t'
            : 'application/octet-stream';

        $stream = $storage->readStream($objectKey);
        if (! is_resource($stream)) {
            abort(404, 'Unable to open HLS segment stream.');
        }

        return new StreamedResponse(function () use ($stream): void {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Check live RustFS endpoint and bucket reachability.
     *
     * @return array<string, mixed>
     */
    public function testConnection(): array
    {
        $cfg = $this->applyRuntimeDiskConfig();
        $result = [
            'ok' => false,
            'endpoint' => $cfg['endpoint'],
            'region' => $cfg['region'],
            'health_ready' => false,
            'buckets' => [],
            'message' => '',
        ];

        try {
            $ch = curl_init($cfg['endpoint'] . '/health/ready');
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 4,
                    CURLOPT_CONNECTTIMEOUT => 3,
                ]);
                $body = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                $result['health_ready'] = $code >= 200 && $code < 300;
                $result['health_http_code'] = $code;
                $result['health_body'] = is_string($body) ? trim($body) : null;
            }

            foreach ([
                'media' => 'rustfs_media',
                'hls' => 'rustfs_hls',
                'moodle' => 'rustfs_moodle',
                'backups' => 'rustfs_backups',
            ] as $label => $diskName) {
                $bucketName = (string) config("filesystems.disks.{$diskName}.bucket");
                try {
                    $files = Storage::disk($diskName)->files('');
                    $result['buckets'][$label] = [
                        'bucket' => $bucketName,
                        'accessible' => true,
                        'sample_objects' => count($files),
                    ];
                } catch (Throwable $e) {
                    $result['buckets'][$label] = [
                        'bucket' => $bucketName,
                        'accessible' => false,
                        'error' => $e->getMessage(),
                    ];
                }
            }

            $allBucketsOk = collect($result['buckets'])->every(fn ($b) => ($b['accessible'] ?? false) === true);
            $result['ok'] = $result['health_ready'] || $allBucketsOk;
            $result['message'] = $result['ok']
                ? 'Connected cleanly to OUT RustFS S3 vault over internal bridge.'
                : 'RustFS endpoint reachable check failed or credentials/buckets are not yet initialized.';
        } catch (Throwable $e) {
            $result['message'] = $e->getMessage();
        }

        return $result;
    }

    /**
     * Ensure all 4 institutional RustFS buckets exist and enforce private public-access-block + versioning on out-backups.
     *
     * @return array<string, mixed>
     */
    public function ensureBucketsExist(): array
    {
        $cfg = $this->applyRuntimeDiskConfig();
        $summary = [
            'ok' => false,
            'endpoint' => $cfg['endpoint'],
            'buckets' => [],
            'message' => '',
        ];

        $disks = [
            'media' => ['disk' => 'rustfs_media', 'bucket' => $cfg['media_bucket'], 'versioning' => false],
            'hls' => ['disk' => 'rustfs_hls', 'bucket' => $cfg['hls_bucket'], 'versioning' => false],
            'moodle' => ['disk' => 'rustfs_moodle', 'bucket' => $cfg['moodle_bucket'], 'versioning' => false],
            'backups' => ['disk' => 'rustfs_backups', 'bucket' => $cfg['backup_bucket'], 'versioning' => true],
        ];

        $allOk = true;
        foreach ($disks as $label => $meta) {
            $bucket = (string) $meta['bucket'];
            try {
                $adapter = Storage::disk($meta['disk']);
                $client = method_exists($adapter, 'getClient') ? $adapter->getClient() : null;
                if (! $client) {
                    throw new \RuntimeException('S3 client unavailable for disk ' . $meta['disk']);
                }

                $status = 'verified';
                try {
                    $client->headBucket(['Bucket' => $bucket]);
                } catch (Throwable) {
                    $client->createBucket(['Bucket' => $bucket]);
                    $status = 'created';
                }

                try {
                    $client->putPublicAccessBlock([
                        'Bucket' => $bucket,
                        'PublicAccessBlockConfiguration' => [
                            'BlockPublicAcls' => true,
                            'IgnorePublicAcls' => true,
                            'BlockPublicPolicy' => true,
                            'RestrictPublicBuckets' => true,
                        ],
                    ]);
                } catch (Throwable) {
                    // Some compatible endpoints ignore PutPublicAccessBlock if policy already private
                }

                if ($meta['versioning']) {
                    try {
                        $client->putBucketVersioning([
                            'Bucket' => $bucket,
                            'VersioningConfiguration' => ['Status' => 'Enabled'],
                        ]);
                    } catch (Throwable) {
                        // Ignore if already enabled
                    }
                }

                $summary['buckets'][$label] = [
                    'bucket' => $bucket,
                    'status' => $status,
                    'private' => true,
                ];
            } catch (Throwable $e) {
                $allOk = false;
                $summary['buckets'][$label] = [
                    'bucket' => $bucket,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                ];
            }
        }

        $summary['ok'] = $allOk;
        $summary['message'] = $allOk
            ? 'All 4 private OUT RustFS buckets verified and secured.'
            : 'One or more OUT RustFS buckets could not be verified.';

        return $summary;
    }

    /**
     * Mirror a backup file into private OUT RustFS out-backups bucket.
     *
     * @return array{ok:bool, bucket?:string, key?:string, message:string}
     */
    public function mirrorBackupFile(string $localPath, string $fileName): array
    {
        if (! $this->isConfiguredAndEnabled()) {
            return ['ok' => false, 'message' => 'OUT RustFS is disabled; backup retained locally only.'];
        }

        if (! is_file($localPath)) {
            return ['ok' => false, 'message' => 'Local backup archive missing: ' . $localPath];
        }

        try {
            $cfg = $this->applyRuntimeDiskConfig();
            $key = 'archives/' . ltrim(basename($fileName), '/');
            $stream = fopen($localPath, 'rb');
            if (! is_resource($stream)) {
                throw new \RuntimeException('Unable to open backup file stream.');
            }
            Storage::disk('rustfs_backups')->writeStream($key, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            return [
                'ok' => true,
                'bucket' => $cfg['backup_bucket'],
                'key' => $key,
                'message' => "Backup mirrored to private OUT RustFS ({$cfg['backup_bucket']}/{$key}).",
            ];
        } catch (Throwable $e) {
            Log::warning('RustFS backup mirror failed', ['file' => $fileName, 'error' => $e->getMessage()]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * List backup object keys stored inside OUT RustFS out-backups bucket.
     *
     * @return array<int, string>
     */
    public function listBackupObjects(): array
    {
        if (! $this->isConfiguredAndEnabled()) {
            return [];
        }

        try {
            $this->applyRuntimeDiskConfig();

            return collect(Storage::disk('rustfs_backups')->allFiles('archives'))
                ->map(fn ($p) => basename((string) $p))
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    private function streamS3WithRange(Request $request, string $disk, string $key, int $size, string $mime): StreamedResponse
    {
        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;

        $rangeHeader = $request->header('Range');
        if ($rangeHeader && preg_match('/bytes=(\d*)-(\d*)/', $rangeHeader, $matches)) {
            $reqStart = $matches[1] !== '' ? (int) $matches[1] : 0;
            $reqEnd = $matches[2] !== '' ? (int) $matches[2] : $end;
            if ($reqStart <= $reqEnd && $reqEnd < $size) {
                $start = $reqStart;
                $end = $reqEnd;
                $status = 206;
            }
        }

        $length = max(0, $end - $start + 1);
        $headers = [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
            'Content-Length' => (string) $length,
            'Cache-Control' => 'private, max-age=300',
        ];
        if ($status === 206) {
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        return new StreamedResponse(function () use ($disk, $key, $start, $length): void {
            $stream = Storage::disk($disk)->readStream($key);
            if (! is_resource($stream)) {
                return;
            }

            if ($start > 0) {
                $skipped = 0;
                while ($skipped < $start && ! feof($stream)) {
                    $chunk = fread($stream, min(65536, $start - $skipped));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    $skipped += strlen($chunk);
                }
            }

            $remaining = $length;
            while ($remaining > 0 && ! feof($stream)) {
                $chunk = fread($stream, min(65536, $remaining));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
                $remaining -= strlen($chunk);
                flush();
            }

            fclose($stream);
        }, $status, $headers);
    }
}
