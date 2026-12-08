<?php

namespace PHPNomad\Integrations\WordPress\Cache;

use PHPNomad\Cache\Exceptions\CachedItemNotFoundException;
use PHPNomad\Cache\Interfaces\BulkCacheStrategy;
use PHPNomad\Cache\Traits\WithExistsCheck;

class ObjectCacheStrategy implements BulkCacheStrategy
{
    use WithExistsCheck;

    /** @inheritDoc */
    public function get(string $key)
    {
        $found = false;
        $cache = wp_cache_get($key, '', false, $found);

        if (!$found) {
            throw new CachedItemNotFoundException('Cached item ' . $key . ' Was not found');
        }

        return $cache;
    }

    public function getMultiple(array $keys): array
    {
        $hits = [];
        $values = function_exists('wp_cache_get_multiple') ? wp_cache_get_multiple($keys) : array_fill_keys($keys, false);
        foreach ($values as $key => $value) {
            // WordPress uses false for both a miss and a cached boolean.
            if ($value === false) {
                $found = false;
                $value = wp_cache_get($key, '', false, $found);
                if (!$found) {
                    continue;
                }
            }
            $hits[$key] = $value;
        }
        return $hits;
    }

    public function setMultiple(array $values, ?int $ttl): void
    {
        if (function_exists('wp_cache_set_multiple')) {
            wp_cache_set_multiple($values, '', $ttl ?? 0);
            return;
        }

        foreach ($values as $key => $value) {
            $this->set($key, $value, $ttl);
        }
    }

    /** @inheritDoc */
    public function set(string $key, $value, ?int $ttl): void
    {
        wp_cache_set($key, $value, '', $ttl);
    }

    /** @inheritDoc */
    public function delete(string $key): void
    {
        wp_cache_delete($key);
    }

    /** @inheritDoc */
    public function clear(): void
    {
        wp_cache_flush();
    }
}