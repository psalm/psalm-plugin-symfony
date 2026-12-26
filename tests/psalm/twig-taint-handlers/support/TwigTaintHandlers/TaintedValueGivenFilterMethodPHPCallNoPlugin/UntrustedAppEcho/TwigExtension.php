<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterMethodPHPCallNoPlugin\UntrustedAppEcho;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app160_echo', [self::class, 'echo']),
        ];
    }

    public static function echo(string $value): string
    {
        return $value;
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
