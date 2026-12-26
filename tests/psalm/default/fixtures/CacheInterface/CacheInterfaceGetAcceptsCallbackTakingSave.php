<?php // CacheInterface::get accepts a callback taking the save flag by value, or not taking it

namespace CacheInterface\CacheInterfaceGetAcceptsCallbackTakingSave;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

function test(CacheInterface $cache): string
{
    $first = $cache->get('first', function (ItemInterface $item): string {
        $item->expiresAfter(3600);

        return 'first';
    });
    $second = $cache->get('second', function (ItemInterface $item, bool $save): string {
        return $save ? 'saved' : 'second';
    });

    return $first.$second;
}
