<?php

namespace PHPNomad\Integrations\WordPress\Cache {
    // WordPress represents both a miss and a stored boolean false as false in multi-get.
    function wp_cache_get_multiple(array $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = array_key_exists($key, $GLOBALS['_batch_cache']) ? $GLOBALS['_batch_cache'][$key] : false;
        }
        return $result;
    }

    function wp_cache_get($key, $group, $force, &$found)
    {
        $found = array_key_exists($key, $GLOBALS['_batch_cache']);
        return $found ? $GLOBALS['_batch_cache'][$key] : false;
    }

    function wp_cache_set_multiple(array $values, string $group, int $ttl): void
    {
        $GLOBALS['_batch_cache'] = $values + $GLOBALS['_batch_cache'];
        $GLOBALS['_batch_ttl'] = $ttl;
    }
}

namespace PHPNomad\Integrations\WordPress\Tests\Unit\Cache {
    use PHPNomad\Integrations\WordPress\Cache\ObjectCacheStrategy;
    use PHPNomad\Integrations\WordPress\Tests\TestCase;

    class ObjectCacheStrategyTest extends TestCase
    {
        public function testBulkReadsDistinguishCachedFalseAndNullFromMisses(): void
        {
            $GLOBALS['_batch_cache'] = [];
            try {
                $cache = new ObjectCacheStrategy();
                $cache->setMultiple(['zero' => 0, 'no' => false, 'nil' => null], null);

                $this->assertSame(['no' => false, 'nil' => null, 'zero' => 0], $cache->getMultiple(['no', 'nil', 'missing', 'zero']));
                $this->assertSame(0, $GLOBALS['_batch_ttl']);
            } finally {
                unset($GLOBALS['_batch_cache'], $GLOBALS['_batch_ttl']);
            }
        }
    }
}
