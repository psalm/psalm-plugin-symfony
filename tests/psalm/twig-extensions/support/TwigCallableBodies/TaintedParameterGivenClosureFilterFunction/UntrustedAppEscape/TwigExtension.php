<?php

namespace TwigCallableBodies\TaintedParameterGivenClosureFilterFunction\UntrustedAppEscape;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app131_escape', static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES)),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('app131_escape', static function (string $value): string {
                return htmlspecialchars($value, ENT_QUOTES);
            }),
        ];
    }
}
