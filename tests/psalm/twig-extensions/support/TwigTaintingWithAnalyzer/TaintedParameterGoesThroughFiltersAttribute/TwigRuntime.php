<?php

namespace TwigTaintingWithAnalyzer\TaintedParameterGoesThroughFiltersAttribute;

use Twig\Attribute\AsTwigFilter;

/**
 * @psalm-pure
 * @psalm-suppress UnusedClass
 */
final class TwigRuntime
{
    /**
     * @psalm-pure
     * @psalm-taint-escape html
     * @psalm-taint-escape has_quotes
     */
    #[AsTwigFilter('html_escape184')]
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }

    /**
     * @psalm-pure
     */
    #[AsTwigFilter('pass_through184')]
    public static function passThrough(string $value): string
    {
        return $value;
    }
}
