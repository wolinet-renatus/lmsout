<?php

/**
 * OUT SCLMS — LessonAttachment Eloquent Model.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonAttachment extends Model
{
    protected $fillable = [
        'lesson_id',
        'title',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'storage_disk',
        'downloadable',
        'order',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'downloadable' => 'boolean',
        'order' => 'integer',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
