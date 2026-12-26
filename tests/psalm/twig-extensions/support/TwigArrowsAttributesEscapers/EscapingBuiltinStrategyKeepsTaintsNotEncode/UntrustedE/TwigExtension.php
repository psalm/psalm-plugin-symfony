<?php

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyKeepsTaintsNotEncode\UntrustedE;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app54_shell', [self::class, 'appShell']),
        ];
    }

    /**
     * @psalm-taint-sink shell $value
     */
    public static function appShell(string $value): string // error: TaintedShell
    {
        return $value;
    }
}
