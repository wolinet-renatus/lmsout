<?php

/**
 * OUT SCLMS — Background FFmpeg Adaptive HLS Transcoding Job.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Jobs;

use App\Models\Lesson;
use App\Services\RustFsMediaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Queued FFmpeg job generating adaptive multi-bitrate HLS (360p/480p/720p) streams
 * from uploaded lesson videos and pushing segments to private OUT RustFS storage.
 *
 * @author Renatus Bernardo
 */
class TranscodeLessonVideoToHlsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 1800;

    public int $tries = 2;

    public function __construct(public readonly int $lessonId)
    {
        $this->onQueue('media');
    }

    public function handle(RustFsMediaService $rustFs): void
    {
        $lesson = Lesson::find($this->lessonId);
        if (! $lesson || ! $lesson->video_path) {
            return;
        }

        $cfg = $rustFs->applyRuntimeDiskConfig();
        if (! ($cfg['auto_transcode_hls'] ?? true)) {
            return;
        }

        $ffmpeg = $cfg['ffmpeg_binary'] ?: 'ffmpeg';
        $probe = new Process([$ffmpeg, '-version']);
        $probe->run();
        if (! $probe->isSuccessful()) {
            $lesson->update([
                'hls_status' => 'skipped',
                'hls_error' => 'FFmpeg binary not installed on host/worker; falling back to direct byte-range stream.',
            ]);

            return;
        }

        $lesson->update(['hls_status' => 'processing', 'hls_error' => null]);

        $tempDir = storage_path('app/tmp/hls_' . $lesson->id . '_' . uniqid());
        File::ensureDirectoryExists($tempDir);

        try {
            $sourceDisk = $lesson->storage_disk ?: 'public';
            $sourcePath = ltrim($lesson->video_path, '/');
            $localSource = $tempDir . '/input.' . (pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'mp4');

            if (in_array($sourceDisk, ['public', 'local'], true)) {
                $candidate = $sourceDisk === 'local'
                    ? storage_path('app/private/' . $sourcePath)
                    : storage_path('app/public/' . $sourcePath);
                if (! is_file($candidate)) {
                    throw new \RuntimeException("Source video file not found at {$candidate}");
                }
                File::copy($candidate, $localSource);
            } else {
                $stream = Storage::disk($sourceDisk)->readStream($sourcePath);
                if (! is_resource($stream)) {
                    throw new \RuntimeException("Unable to read source video from {$sourceDisk}:{$sourcePath}");
                }
                $out = fopen($localSource, 'wb');
                stream_copy_to_stream($stream, $out);
                fclose($out);
                fclose($stream);
            }

            $outDir = $tempDir . '/out';
            File::ensureDirectoryExists($outDir);

            // Generate 360p and 720p adaptive HLS renditions (resilient for Tanzanian mobile bandwidth)
            $renditions = [
                ['name' => '360p', 'scale' => 'scale=-2:360', 'bitrate' => '750k', 'bandwidth' => 850000, 'res' => '640x360'],
                ['name' => '480p', 'scale' => 'scale=-2:480', 'bitrate' => '1300k', 'bandwidth' => 1450000, 'res' => '854x480'],
                ['name' => '720p', 'scale' => 'scale=-2:720', 'bitrate' => '2500k', 'bandwidth' => 2700000, 'res' => '1280x720'],
            ];

            $masterLines = ['#EXTM3U', '#EXT-X-VERSION:3'];
            foreach ($renditions as $rendition) {
                $subDir = $outDir . '/' . $rendition['name'];
                File::ensureDirectoryExists($subDir);

                $cmd = [
                    $ffmpeg,
                    '-y',
                    '-i', $localSource,
                    '-vf', $rendition['scale'],
                    '-c:v', 'libx264',
                    '-preset', 'veryfast',
                    '-crf', '23',
                    '-b:v', $rendition['bitrate'],
                    '-c:a', 'aac',
                    '-b:a', '128k',
                    '-hls_time', '6',
                    '-hls_playlist_type', 'vod',
                    '-hls_segment_filename', $subDir . '/seg_%03d.ts',
                    $subDir . '/playlist.m3u8',
                ];

                $process = new Process($cmd, null, null, null, 1500);
                $process->run();
                if (! $process->isSuccessful()) {
                    throw new \RuntimeException('FFmpeg failed for ' . $rendition['name'] . ': ' . $process->getErrorOutput());
                }

                $masterLines[] = sprintf(
                    '#EXT-X-STREAM-INF:BANDWIDTH=%d,RESOLUTION=%s',
                    $rendition['bandwidth'],
                    $rendition['res']
                );
                $masterLines[] = $rendition['name'] . '/playlist.m3u8';
            }

            File::put($outDir . '/master.m3u8', implode("\n", $masterLines) . "\n");

            $targetDisk = $rustFs->isConfiguredAndEnabled() ? 'rustfs_hls' : 'local';
            $targetPrefix = "hls/lessons/{$lesson->id}";

            foreach (File::allFiles($outDir) as $file) {
                $rel = str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());
                Storage::disk($targetDisk)->put(
                    $targetPrefix . '/' . $rel,
                    File::get($file->getRealPath())
                );
            }

            $renditionNames = array_values(array_column($renditions, 'name'));
            $lesson->update([
                'hls_manifest_path' => $targetPrefix . '/master.m3u8',
                'hls_status' => 'ready',
                'hls_error' => null,
                'hls_renditions' => $renditionNames,
                'hls_transcoded_at' => now(),
            ]);

            $lesson->loadMissing('topic.course.instructor');
            $instructor = $lesson->topic?->course?->instructor;
            if ($instructor) {
                app(\App\Services\PortalNotificationService::class)->notifyUser(
                    $instructor,
                    'HLS Adaptive Video Ready',
                    "Lesson \"{$lesson->title}\" finished transcoding (" . implode('/', $renditionNames) . ") in private OUT RustFS.",
                    'success'
                );
            }
        } catch (Throwable $e) {
            Log::error('HLS transcode failed for lesson ' . $lesson->id, ['error' => $e->getMessage()]);
            $lesson->update([
                'hls_status' => 'failed',
                'hls_error' => $e->getMessage(),
            ]);

            $lesson->loadMissing('topic.course.instructor');
            $instructor = $lesson->topic?->course?->instructor;
            if ($instructor) {
                app(\App\Services\PortalNotificationService::class)->notifyUser(
                    $instructor,
                    'HLS Video Transcode Failed',
                    "Adaptive HLS transcoding failed for \"{$lesson->title}\". Check Ecosystem queue status to retry.",
                    'warning'
                );
            }
        } finally {
            File::deleteDirectory($tempDir);
        }
    }
}
