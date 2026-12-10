<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Bundle Model
 *
 * This model represents a course bundle, sold together.
 * @author Renatus Bernardo
 */
class Bundle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'vendor_id',
        'course_category_id',
        'course_language_id',
        'title',
        'description',
        'seo_title',
        'seo_description',
        'seo_tags',
        'featured_image',
        'featured_image_disk',
        'intro_video',
        'intro_video_disk',
        'price',
        'status',          // 'active', 'inactive'
        'approval_status', // 'pending', 'approved', 'rejected'
        'moodle_cohort_id',
        'engine_sync_status',
        'engine_synced_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'moodle_cohort_id' => 'integer',
        'engine_synced_at' => 'datetime',
    ];

    protected $appends = [
        'thumbnail',
        'image',
        'intro_video_url',
    ];

    /**
     * Get the vendor (admin or instructor) that created the bundle.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function categoryRelation(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'course_category_id');
    }

    public function languageRelation(): BelongsTo
    {
        return $this->belongsTo(CourseLanguage::class, 'course_language_id');
    }

    /**
     * Get the courses that are part of this bundle.
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'bundle_courses');
    }

    /**
     * Get the enrollments for this bundle.
     */
    public function bundleEnrollments(): HasMany
    {
        return $this->hasMany(BundleEnrollment::class);
    }

    /**
     * Accessor for computed Thumbnail attribute.
     */
    public function getThumbnailAttribute()
    {
        if (!$this->featured_image) {
            return asset('assets/front/img/home-1/courses/courses-01.jpg');
        }
        if (str_starts_with($this->featured_image, 'http://') || str_starts_with($this->featured_image, 'https://')) {
            return $this->featured_image;
        }
        if (str_starts_with($this->featured_image, 'assets/')) {
            return asset($this->featured_image);
        }
        if (is_file(storage_path('app/public/' . ltrim($this->featured_image, '/')))) {
            return asset('storage/' . ltrim($this->featured_image, '/'));
        }
        $disk = $this->featured_image_disk ?: 'rustfs_media';

        return url('/api/video/stream?path=' . urlencode($this->featured_image) . '&disk=' . urlencode($disk));
    }

    /**
     * Accessor for computed Image attribute.
     */
    public function getImageAttribute()
    {
        return $this->thumbnail;
    }

    /**
     * Sovereign intro trailer video URL via OUT SCLMS streaming endpoint.
     */
    public function getIntroVideoUrlAttribute(): ?string
    {
        if (! $this->intro_video) {
            return null;
        }
        if (str_starts_with($this->intro_video, 'http://') || str_starts_with($this->intro_video, 'https://')) {
            return $this->intro_video;
        }

        $disk = $this->intro_video_disk ?: 'public';

        return url('/api/video/stream?path=' . urlencode($this->intro_video) . '&disk=' . urlencode($disk));
    }

}
