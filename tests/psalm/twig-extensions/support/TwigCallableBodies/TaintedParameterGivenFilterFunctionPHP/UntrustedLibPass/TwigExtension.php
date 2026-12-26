<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHP\UntrustedLibPass;

use TwigCallableBodies\TaintedParameterGivenFilterFunctionPHP\UntrustedLibPass\Library;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('lib127_pass', [Library::class, 'pass']),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('lib127_pass', [Library::class, 'pass']),
        ];
    }
}
