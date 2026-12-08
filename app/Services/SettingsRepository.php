<?php

namespace App\Services;

use App\Models\PlatformSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Settings Repository
 *
 * This repository is responsible for managing the platform settings.
 *
 * @package App\Services
 * @author Renatus Bernardo
 */
class SettingsRepository
{
    public const CACHE_KEY = 'lmsout.platform_settings.raw_v1';
    private const CONTAINER_KEY = 'lmsout.platform_settings.raw_map';
    private const CACHE_TTL_SECONDS = 300;

    /**
     * All.
     */
    public function all()
    {
        $decoded = [];
        foreach ($this->loadRawMap() as $key => $row) {
            $decoded[$key] = $this->decodeRawRow($key, $row['payload'] ?? null, (bool) ($row['is_encrypted'] ?? false));
        }

        return $decoded;
    }

    /**
     * Get.
     */
    public function get(string $key, $default = null)
    {
        $map = $this->loadRawMap();
        [$baseKey, $nested] = $this->splitKeyFromMap($key, $map);

        if (! array_key_exists($baseKey, $map)) {
            return $default;
        }

        $row = $map[$baseKey];
        $data = $this->decodeRawRow($baseKey, $row['payload'] ?? null, (bool) ($row['is_encrypted'] ?? false));

        if ($nested !== null) {
            return Arr::get($data, $nested, $default);
        }

        return $data ?? $default;
    }

    /**
     * For group.
     */
    public function forGroup(string $group): array
    {
        $decoded = [];
        foreach ($this->loadRawMap() as $key => $row) {
            if (($row['group'] ?? null) === $group) {
                $decoded[$key] = $this->decodeRawRow($key, $row['payload'] ?? null, (bool) ($row['is_encrypted'] ?? false));
            }
        }

        return $decoded;
    }

    /**
     * Set.
     */
    public function set(string $key, $value, string $group, string $type = 'string', bool $encrypted = false): PlatformSetting
    {
        $payload = $encrypted
            ? ['encrypted' => $this->encryptPayload($value)]
            : ['data' => $value];

        $setting = PlatformSetting::updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'type' => $type,
                'payload' => $payload,
                'is_encrypted' => $encrypted,
            ]
        );

        $this->flushCache();

        return $setting;
    }

    /**
     * Update group.
     */
    public function updateGroup(string $group, array $values): void
    {
        foreach ($values as $key => $config) {
            $value = $config['value'] ?? $config['data'] ?? null;
            $type = $config['type'] ?? 'string';
            $encrypted = (bool) ($config['encrypted'] ?? false);

            $this->set($key, $value, $group, $type, $encrypted);
        }
    }

    /**
     * Flush request-scoped and shared Redis caches for platform settings.
     */
    public function flushCache(): void
    {
        app()->forgetInstance(self::CONTAINER_KEY);

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Ignore cache store failures during early bootstrap or CLI builds.
        }
    }

    /**
     * Load the raw platform_settings map once per request (backed by Redis outside unit tests).
     *
     * @return array<string, array{group: ?string, type: ?string, payload: mixed, is_encrypted: bool}>
     */
    protected function loadRawMap(): array
    {
        if (app()->bound(self::CONTAINER_KEY)) {
            return app(self::CONTAINER_KEY);
        }

        $fetcher = static function (): array {
            return PlatformSetting::query()
                ->select(['key', 'group', 'type', 'payload', 'is_encrypted'])
                ->get()
                ->mapWithKeys(static function (PlatformSetting $setting): array {
                    return [
                        $setting->key => [
                            'group' => $setting->group,
                            'type' => $setting->type,
                            'payload' => $setting->payload,
                            'is_encrypted' => (bool) $setting->is_encrypted,
                        ],
                    ];
                })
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
     * Decode payload.
     */
    protected function decodePayload(PlatformSetting $setting)
    {
        return $this->decodeRawRow($setting->key, $setting->payload, (bool) $setting->is_encrypted);
    }

    /**
     * Decode a raw settings payload row, decrypting when marked encrypted.
     */
    protected function decodeRawRow(string $key, $payload, bool $isEncrypted)
    {
        if ($isEncrypted) {
            $encrypted = is_array($payload) ? ($payload['encrypted'] ?? null) : null;

            if (! $encrypted) {
                return null;
            }

            try {
                $json = Crypt::decryptString($encrypted);

                return json_decode($json, true);
            } catch (Throwable $exception) {
                Log::warning('Failed to decrypt platform setting', [
                    'key' => $key,
                    'message' => $exception->getMessage(),
                ]);

                return null;
            }
        }

        return is_array($payload) ? ($payload['data'] ?? null) : null;
    }

    /**
     * Encrypt payload.
     */
    protected function encryptPayload($value): string
    {
        $json = json_encode($value);

        return Crypt::encryptString($json ?: 'null');
    }

    /**
     * Resolve dotted key lookups against the cached map without per-segment DB queries.
     */
    protected function splitKeyFromMap(string $key, array $map): array
    {
        if (str_contains($key, '.')) {
            $segments = explode('.', $key);

            while (count($segments) > 1) {
                $base = implode('.', array_slice($segments, 0, count($segments) - 1));
                $nested = implode('.', array_slice($segments, count($segments) - 1));

                if (array_key_exists($base, $map)) {
                    return [$base, $nested];
                }

                array_pop($segments);
            }
        }

        return [$key, null];
    }

    /**
     * Split key.
     */
    protected function splitKey(string $key): array
    {
        return $this->splitKeyFromMap($key, $this->loadRawMap());
    }
}
