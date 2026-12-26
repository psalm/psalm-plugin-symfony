<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppCleanMethod;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app154_clean_method', [$this, 'cleanMethod']),
        ];
    }

    public function cleanMethod(string $value): string
    {
        return $value;
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
