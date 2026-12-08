<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Frontend Setting Model
 *
 * This model represents a setting for the frontend.
 *
 * @package App\Models
 * @author Renatus Bernardo
 */
class FrontendSetting extends Model
{
    public const CACHE_KEY = 'lmsout.frontend_settings.map_v1';
    private const CONTAINER_KEY = 'lmsout.frontend_settings.map';
    private const CACHE_TTL_SECONDS = 300;

    protected $fillable = [
        'key',
        'value',
    ];

    protected $casts = [
        'value' => 'array',
    ];

    /**
     * Flush cached frontend settings whenever a row changes.
     */
    protected static function booted(): void
    {
        static::saved(static fn () => self::flushCache());
        static::deleted(static fn () => self::flushCache());
    }

    /**
     * Get value.
     */
    public static function getValue(string $key, $default = null)
    {
        $map = self::loadAllMap();
        $value = $map[$key] ?? $default;

        return is_array($value) ? self::resolveStoredUrls($value) : $value;
    }

    /**
     * Flush request-scoped and Redis caches for frontend settings.
     */
    public static function flushCache(): void
    {
        app()->forgetInstance(self::CONTAINER_KEY);

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Ignore cache store failures during early bootstrap.
        }
    }

    /**
     * Load all frontend settings once per request (backed by Redis outside unit tests).
     *
     * @return array<string, mixed>
     */
    private static function loadAllMap(): array
    {
        if (app()->bound(self::CONTAINER_KEY)) {
            return app(self::CONTAINER_KEY);
        }

        $fetcher = static function (): array {
            return self::query()
                ->select(['key', 'value'])
                ->get()
                ->mapWithKeys(static fn (self $setting): array => [$setting->key => $setting->value])
                ->all();
        };

        try {
            if (app()->runningUnitTests()) {
                $map = $fetcher();
            } else {
                try {
                    $map = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, $fetcher);
                } catch (Throwable) {
                    $map = $fetcher();
                }
            }
        } catch (Throwable) {
            return [];
        }

        app()->instance(self::CONTAINER_KEY, $map);

        return $map;
    }

    /**
     * Normalize stored relative or legacy localhost/subdirectory URLs in setting arrays.
     */
    private static function resolveStoredUrls(array $items): array
    {
        foreach ($items as $k => $v) {
            if (is_array($v)) {
                $items[$k] = self::resolveStoredUrls($v);
            } elseif (
                is_string($v)
                && is_string($k)
                && $k !== 'embed_url'
                && ($k === 'url' || $k === 'href' || str_ends_with($k, '_url'))
            ) {
                $items[$k] = resolve_app_url($v, '');
            }
        }

        return $items;
    }

    /**
     * Set value.
     */
    public static function setValue(string $key, $value): self
    {
        return self::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
