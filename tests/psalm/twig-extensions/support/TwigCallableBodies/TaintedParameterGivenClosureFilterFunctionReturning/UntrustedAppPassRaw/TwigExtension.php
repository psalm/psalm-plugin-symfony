<?php

namespace TwigCallableBodies\TaintedParameterGivenClosureFilterFunctionReturning\UntrustedAppPassRaw;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app133_pass', static fn (string $value): string => trim($value)),
        ];
    }
}
