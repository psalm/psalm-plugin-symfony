<?php

namespace TwigTaintingWithAnalyzer\TaintedParameterDisplayedRawFilterExtension;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * @psalm-pure
 */
final class Escaper
{
    /**
     * @psalm-pure
     */
    public function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}

final class TwigExtension extends AbstractExtension
{
    public function __construct(private Escaper $escaper)
    {
    }

    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app185_escape', [$this->escaper, 'escape'])];
    }
}
