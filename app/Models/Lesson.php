<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Lesson Model
 *
 * This model represents a lesson for a course.
 *
 * @package App\Models
 * @author Renatus Bernardo
 */
class Lesson extends Model
{
    protected $fillable = [
        'course_topic_id',
        'title',
        'lesson_type',
        'description',
        'content_text',
        'video_type',
        'video_url',
        'video_path',
        'storage_disk',
        'hls_manifest_path',
        'hls_status',
        'hls_error',
        'hls_renditions',
        'hls_transcoded_at',
        'moodle_course_id',
        'moodle_cmid',
        'moodle_launch_url',
        'interactive_package_path',
        'attachment_path',
        'attachment_name',
        'attachment_type',
        'interactive_config',
        'duration',
        'is_preview',
        'is_free',
        'drip_days',
        'drip_date',
        'min_quiz_pass_score',
        'completion_rule',
        'xp_points',
        'is_live',
        'live_class_id',
        'order',
    ];

    protected $appends = [
        'video_url',
    ];

    protected $casts = [
        'duration'      => 'integer',
        'is_preview'    => 'boolean',
        'is_free'       => 'boolean',
        'drip_days'     => 'integer',
        'drip_date'     => 'datetime',
        'is_live'       => 'boolean',
        'live_class_id' => 'integer',
        'moodle_course_id' => 'integer',
        'moodle_cmid'   => 'integer',
        'interactive_config' => 'array',
        'min_quiz_pass_score' => 'integer',
        'xp_points' => 'integer',
        'hls_renditions' => 'array',
        'hls_transcoded_at' => 'datetime',
        'order'         => 'integer',
    ];

    /**
     * Get the topic that owns the lesson.
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(CourseTopic::class, 'course_topic_id');
    }

    /**
     * Get the live class linked to this lesson.
     */
    public function liveClass(): BelongsTo
    {
        return $this->belongsTo(LiveClass::class, 'live_class_id');
    }

    /**
     * Get the progress records for the lesson.
     */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * Get downloadable/study files attached to this lesson.
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(LessonAttachment::class)->orderBy('order');
    }

    /**
     * Accessor for computed Video url attribute.
     */
    public function getVideoUrlAttribute(): ?string
    {
        // If it's an external URL (YouTube/Vimeo) or Moodle activity, return the raw URL from attributes
        if (in_array($this->video_type, ['url', 'youtube', 'vimeo', 'moodle'], true)) {
            return $this->attributes['video_url'] ?? $this->attributes['moodle_launch_url'] ?? null;
        }

        // Prefer adaptive HLS manifest if transcoded cleanly into RustFS/local vault
        if ($this->hls_status === 'ready' && $this->hls_manifest_path) {
            return app(\App\Services\RustFsMediaService::class)->getLessonPlaybackDescriptor($this)['url'];
        }

        // If it's stored on a sovereign disk (RustFS S3 or local), generate the streaming URL
        if ($this->video_path) {
            if (str_starts_with((string) ($this->storage_disk ?? ''), 'rustfs')) {
                return app(\App\Services\RustFsMediaService::class)->getLessonPlaybackDescriptor($this)['url'];
            }
            $path = ltrim($this->video_path, '/');
            return url('/api/video/stream?path=' . urlencode($path));
        }

        return null;
    }

    /**
     * Get formatted duration as hours:minutes
     */
    public function getFormattedDurationAttribute(): string
    {
        if (!$this->duration || $this->duration <= 0) {
            return '';
        }

        $hours = floor($this->duration / 60);
        $minutes = $this->duration % 60;

        if ($hours > 0) {
            return $hours . ':' . str_pad($minutes, 2, '0', STR_PAD_LEFT);
        }

        return '0:' . str_pad($minutes, 2, '0', STR_PAD_LEFT);
    }
}
