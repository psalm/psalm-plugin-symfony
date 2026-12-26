<?php

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionReturnsItemsComesOutMap\ItemsAppApplyXXFirst;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app36_apply', [self::class, 'appApply']),
        ];
    }

    /**
     * @param list<string>             $values
     * @param \Closure(string): string $arrow
     *
     * @return list<string>
     */
    public static function appApply(array $values, \Closure $arrow): array
    {
        return array_map($arrow, $values);
    }
}

/**
 * @psalm-api
 */
final class User
{
    public function __construct(public string $name)
    {
    }
}
