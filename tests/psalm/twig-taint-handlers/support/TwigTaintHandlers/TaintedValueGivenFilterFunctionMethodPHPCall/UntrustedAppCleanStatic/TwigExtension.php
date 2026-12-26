<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppCleanStatic;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app153_clean_static', [self::class, 'cleanStatic']),
        ];
    }

    public static function cleanStatic(string $value): string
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
