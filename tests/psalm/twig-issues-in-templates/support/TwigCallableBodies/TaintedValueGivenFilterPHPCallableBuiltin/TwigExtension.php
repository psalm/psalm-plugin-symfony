<?php

namespace TwigCallableBodies\TaintedValueGivenFilterPHPCallableBuiltin;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app107_shell', 'shell_exec')];
    }
}
