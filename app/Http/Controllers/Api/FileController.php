<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Services\RustFsMediaService;
use Illuminate\Http\Request;

/**
 * Sovereign File & Adaptive HLS Streaming Controller.
 *
 * Handles local byte-range streaming as well as private OUT RustFS S3
 * streaming and HLS `.m3u8` / `.ts` segment playback.
 *
 * @author Renatus Bernardo
 */
class FileController extends Controller
{
    public function __construct(
        private readonly RustFsMediaService $rustFs
    ) {
    }

    /**
     * Stream a video file with byte-range support (legacy path or explicit disk).
     */
    public function stream(Request $request)
    {
        $path = (string) $request->query('path', '');
        $disk = (string) $request->query('disk', 'public');

        if ($path === '') {
            return response()->json(['error' => 'Path is required'], 400);
        }

        if (! in_array($disk, ['public', 'local', 'rustfs_media', 'rustfs_hls'], true)) {
            return response()->json(['error' => 'Invalid storage disk'], 400);
        }

        return $this->rustFs->streamObject($request, $disk, $path);
    }

    /**
     * Signed sovereign video stream for a specific Lesson (MP4/raw fallback or RustFS direct).
     */
    public function streamSigned(Request $request, Lesson $lesson)
    {
        if (! $lesson->video_path) {
            return response()->json(['error' => 'No sovereign video file attached to this lesson.'], 404);
        }

        $disk = $lesson->storage_disk ?: 'public';

        return $this->rustFs->streamObject($request, $disk, $lesson->video_path);
    }

    /**
     * Serve adaptive HLS master/variant playlists (.m3u8) and segments (.ts) from OUT RustFS.
     */
    public function streamHls(Request $request, Lesson $lesson, string $asset)
    {
        return $this->rustFs->serveHlsAsset($lesson, $asset);
    }

    /**
     * Serve private course study files & attachments via signed OUT SCLMS URLs (hiding vault endpoints).
     */
    public function downloadAttachment(Request $request, LessonAttachment $attachment)
    {
        if (! $attachment->file_path) {
            return response()->json(['error' => 'Attachment file not found.'], 404);
        }

        return $this->rustFs->streamObject(
            $request,
            $attachment->storage_disk ?: 'public',
            $attachment->file_path
        );
    }
}
