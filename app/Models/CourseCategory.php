<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Course Category Model
 *
 * Represents top-level categories and nested subcategories for courses and bundles.
 *
 * @package App\Models
 * @author Renatus Bernardo
 */
class CourseCategory extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'icon',
        'image_path',
        'image_disk',
        'description',
        'is_active',
        'display_order',
        'moodle_category_id',
        'engine_synced_at',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'is_active' => 'boolean',
        'display_order' => 'integer',
        'moodle_category_id' => 'integer',
        'engine_synced_at' => 'datetime',
    ];

    protected $appends = [
        'image_url',
    ];

    /**
     * Booted.
     */
    protected static function booted(): void
    {
        static::saving(function (CourseCategory $category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    /**
     * Parent top-level category when this record is a subcategory.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Child subcategories belonging to this category.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('display_order')
            ->orderBy('name');
    }

    /**
     * Alias for active child subcategories.
     */
    public function subcategories(): HasMany
    {
        return $this->children()->where('is_active', true);
    }

    /**
     * Courses assigned directly to this primary category.
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'course_category_id');
    }

    /**
     * Courses assigned to this record as a subcategory.
     */
    public function subcategoryCourses(): HasMany
    {
        return $this->hasMany(Course::class, 'course_subcategory_id');
    }

    /**
     * Sovereign public/RustFS-backed image URL for this category or subcategory.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }
        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }
        if (str_starts_with($this->image_path, 'assets/')) {
            return asset($this->image_path);
        }
        if (is_file(storage_path('app/public/' . ltrim($this->image_path, '/')))) {
            return asset('storage/' . ltrim($this->image_path, '/'));
        }

        $disk = $this->image_disk ?: 'rustfs_media';
        return url('/api/video/stream?path=' . urlencode($this->image_path) . '&disk=' . urlencode($disk));
    }
}
