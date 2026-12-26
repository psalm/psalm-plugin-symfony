<?php // CacheInterface::get() returns what its callback returns

namespace CacheInterface;

use Psr\Cache\CacheItemInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

use function Psalm\Testing\assertType;

function test(CacheInterface $cache): void
{
    assertType('\stdClass', $cache->get('key', fn (CacheItemInterface $item, bool &$save): \stdClass => new \stdClass()));

    // The callback may take the save flag by value, or not at all
    assertType('string', $cache->get('key', fn (ItemInterface $item, bool $save): string => $item->getKey()));
    assertType('string', $cache->get('key', fn (ItemInterface $item): string => $item->getKey()));
}
