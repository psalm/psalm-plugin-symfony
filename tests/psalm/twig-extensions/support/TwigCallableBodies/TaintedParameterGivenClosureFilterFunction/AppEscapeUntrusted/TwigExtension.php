<?php

namespace TwigCallableBodies\TaintedParameterGivenClosureFilterFunction\AppEscapeUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app132_escape', static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES)),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('app132_escape', static function (string $value): string {
                return htmlspecialchars($value, ENT_QUOTES);
            }),
        ];
    }
}
