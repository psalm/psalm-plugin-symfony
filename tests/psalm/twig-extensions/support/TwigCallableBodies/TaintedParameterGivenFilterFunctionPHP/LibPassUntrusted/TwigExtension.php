<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHP\LibPassUntrusted;

use TwigCallableBodies\TaintedParameterGivenFilterFunctionPHP\LibPassUntrusted\Library;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('lib128_pass', [Library::class, 'pass']),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('lib128_pass', [Library::class, 'pass']),
        ];
    }
}
