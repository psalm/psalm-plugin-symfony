<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterMethodPHPCallNoPlugin\UntrustedAppLibrary;

use TwigTaintHandlers\TaintedValueGivenFilterMethodPHPCallNoPlugin\UntrustedAppLibrary\Library;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app161_library', [Library::class, 'library']),
        ];
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
