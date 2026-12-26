<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBody\AppEscapeUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app76_escape', [self::class, 'appEscape'])];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app76_escape', [self::class, 'appEscape'])];
    }

    public static function appEscape(string $value): string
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
