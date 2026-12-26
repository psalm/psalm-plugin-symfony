<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHPCallable\UntrustedLibEscape;

use TwigCallableBodies\TaintedParameterGivenFilterFunctionPHPCallable\UntrustedLibEscape\Library;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('lib129_escape', [Library::class, 'escape']),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('lib129_escape', [Library::class, 'escape']),
        ];
    }
}
