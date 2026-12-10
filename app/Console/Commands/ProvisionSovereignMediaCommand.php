<?php

/**
 * OUT SCLMS — Sovereign Media Vault & Academic Engine Backfill Command.
 *
 * Replaces any legacy external YouTube/Vimeo embeds on courses/lessons with a
 * native sovereign OUT SCLMS MP4/HLS asset stored in RustFS / local vault, and
 * optionally syncs course categories and published courses to the headless engine.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Console\Commands;

use App\Jobs\TranscodeLessonVideoToHlsJob;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Lesson;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ProvisionSovereignMediaCommand extends Command
{
    protected $signature = 'lmsout:provision-sovereign-media
                            {--sync-engine : Also sync course categories and published courses with the academic engine}
                            {--transcode-hls : Transcode provisioned lesson videos into adaptive HLS renditions}';

    protected $description = 'Replace legacy YouTube/Vimeo URLs with native OUT SCLMS RustFS/HLS sovereign media and sync academic catalog.';

    public function handle(RustFsMediaService $rustFs, MoodleBridgeService $bridge): int
    {
        $relativePath = 'courses/videos/sovereign/lmsout-overview.mp4';
        $publicFallbackPath = public_path('assets/media/lmsout-overview.mp4');
        $storagePublicPath = storage_path('app/public/' . $relativePath);

        if (! is_file($storagePublicPath) && is_file($publicFallbackPath)) {
            @mkdir(dirname($storagePublicPath), 0755, true);
            copy($publicFallbackPath, $storagePublicPath);
        }

        if (! is_file($storagePublicPath)) {
            $this->error("Sovereign sample video missing at {$storagePublicPath} and {$publicFallbackPath}.");
            return self::FAILURE;
        }

        $targetDisk = 'public';
        if ($rustFs->isConfiguredAndEnabled()) {
            try {
                $rustFs->applyRuntimeDiskConfig();
                Storage::disk('rustfs_media')->put($relativePath, file_get_contents($storagePublicPath));
                $targetDisk = 'rustfs_media';
                $this->info("Uploaded sovereign sample video to RustFS (rustfs_media:{$relativePath}).");
            } catch (\Throwable $e) {
                $this->warn('RustFS upload skipped, keeping local public disk: ' . $e->getMessage());
            }
        }

        // Backfill course intro videos that still contain legacy YouTube/Vimeo URLs
        $updatedCourses = 0;
        Course::query()->chunkById(50, function ($courses) use ($relativePath, $targetDisk, &$updatedCourses): void {
            foreach ($courses as $course) {
                $intro = (string) ($course->intro_video ?? '');
                if ($intro !== '' && ! preg_match('/(youtube\.com|youtu\.be|vimeo\.com)/i', $intro)) {
                    continue;
                }
                if ($intro === '' && ! in_array((int) $course->id, [1, 2, 3, 4, 5, 6, 23], true)) {
                    continue;
                }
                $course->update([
                    'intro_video' => $relativePath,
                    'intro_video_disk' => $targetDisk,
                ]);
                $updatedCourses++;
            }
        });
        $this->info("Updated {$updatedCourses} courses with sovereign OUT SCLMS intro video.");

        // Backfill lessons that still contain legacy YouTube/Vimeo URLs or empty starter lessons
        $updatedLessons = 0;
        $transcodedCount = 0;
        $transcode = (bool) $this->option('transcode-hls');

        Lesson::query()->chunkById(100, function ($lessons) use ($relativePath, $targetDisk, $transcode, &$updatedLessons, &$transcodedCount): void {
            foreach ($lessons as $lesson) {
                $rawUrl = (string) ($lesson->getRawOriginal('video_url') ?? '');
                $isLegacyExternal = $rawUrl !== '' && preg_match('/(youtube\.com|youtu\.be|vimeo\.com)/i', $rawUrl);
                $needsMedia = $isLegacyExternal || ($lesson->video_type === 'url' && $rawUrl === '' && ! $lesson->video_path && ! $lesson->is_live);

                if ($needsMedia) {
                    $lesson->update([
                        'video_type' => 'rustfs',
                        'video_url' => null,
                        'video_path' => $relativePath,
                        'storage_disk' => $targetDisk,
                        'hls_status' => 'raw',
                    ]);
                    $updatedLessons++;
                }

                if ($transcode && in_array($lesson->video_type, ['upload', 'rustfs'], true) && $lesson->video_path && $lesson->hls_status !== 'ready') {
                    TranscodeLessonVideoToHlsJob::dispatchSync($lesson->id);
                    $transcodedCount++;
                }
            }
        });

        $this->info("Migrated {$updatedLessons} lessons to sovereign OUT SCLMS streams ({$transcodedCount} HLS-transcoded).");

        if ($this->option('sync-engine')) {
            $catsSynced = 0;
            foreach (CourseCategory::orderBy('id')->get() as $cat) {
                $r = $bridge->syncCategoryToEngine($cat);
                if (! empty($r['ok'])) {
                    $catsSynced++;
                }
            }
            $coursesSynced = 0;
            foreach (Course::where('status', 'published')->orderBy('id')->get() as $c) {
                $r = $bridge->syncCourseToEngine($c);
                if (! empty($r['ok'])) {
                    $coursesSynced++;
                }
            }
            $this->info("Engine sync complete: {$catsSynced} categories, {$coursesSynced} published courses.");
        }

        return self::SUCCESS;
    }
}
