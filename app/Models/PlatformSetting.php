<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Platform Setting Model
 *
 * This model represents a setting for the platform.
 *
 * @package App\Models
 * @author Renatus Bernardo
 */
class PlatformSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'group',
        'key',
        'type',
        'payload',
        'is_encrypted',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_encrypted' => 'boolean',
    ];

    /**
     * Clear repository settings cache whenever platform settings mutate.
     */
    protected static function booted(): void
    {
        $flush = static function (): void {
            app(\App\Services\SettingsRepository::class)->flushCache();
        };

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * Get value.
     */
    public function getValue(string $default = null)
    {
        return $this->payload['value'] ?? $default;
    }
}
