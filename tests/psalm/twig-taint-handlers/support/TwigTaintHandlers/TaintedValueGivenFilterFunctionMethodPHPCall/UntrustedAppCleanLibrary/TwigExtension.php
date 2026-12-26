<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppCleanLibrary;

use TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppCleanLibrary\Library;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app156_clean_library', [Library::class, 'cleanLibrary']),
        ];
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
