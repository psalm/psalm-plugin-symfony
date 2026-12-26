<?php

namespace TwigTaintingWithAnalyzer\TaintedParameterGoesThroughEscapingFilterName;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('*_escape183', [self::class, 'escape'])];
    }

    /**
     * @psalm-pure
     * @psalm-taint-escape html
     * @psalm-taint-escape has_quotes
     */
    public static function escape(string $strategy, string $value): string
    {
        return 'html' === $strategy ? htmlspecialchars($value, ENT_QUOTES) : $value;
    }
}
