<?php // CacheInterface::get has the same return type as the passed callback

namespace CacheInterface\CacheInterfaceGetSameReturnTypePassedCallback;

use Psr\Cache\CacheItemInterface;
use Symfony\Contracts\Cache\CacheInterface;

function test(CacheInterface $cache): \stdClass
{
    return $cache->get('key', function (CacheItemInterface $item, bool &$save): \stdClass {
        return new \stdClass();
    });
}
