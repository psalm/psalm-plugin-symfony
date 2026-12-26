<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppCleanFunction;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

function cleanFunction(string $value): string
{
    return $value;
}

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app155_clean_function', 'TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppCleanFunction\cleanFunction'),
        ];
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
