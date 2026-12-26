<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppHtmlspecialchars;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app159_htmlspecialchars', 'htmlspecialchars'),
        ];
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
