<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterBodyEscapesDisplayed;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app164_dirty', [self::class, 'dirtyEscape']),
        ];
    }

    public static function dirtyEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
