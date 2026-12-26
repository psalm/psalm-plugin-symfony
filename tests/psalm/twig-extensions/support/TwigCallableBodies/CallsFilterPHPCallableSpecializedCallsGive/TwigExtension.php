<?php

namespace TwigCallableBodies\CallsFilterPHPCallableSpecializedCallsGive;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * @psalm-api
 */
class TwigExtension extends AbstractExtension
{
    public static int $calls = 0;

    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app108_count', [self::class, 'appCount'])];
    }

    /**
     * @psalm-taint-specialize
     */
    public static function appCount(string $value): string
    {
        ++self::$calls;

        return $value;
    }
}
