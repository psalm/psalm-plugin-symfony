<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHPCallable\LibEscapeUntrusted;

use TwigCallableBodies\TaintedParameterGivenFilterFunctionPHPCallable\LibEscapeUntrusted\Library;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('lib130_escape', [Library::class, 'escape']),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('lib130_escape', [Library::class, 'escape']),
        ];
    }
}
