<?php

namespace TwigCallableBodies\TaintedParameterGivenClosureFilterFunctionReturning\AppEchoUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('app134_echo', static function (string $value): string {
                echo $value; // error: TaintedHtml, TaintedTextWithQuotes

                return '';
            }),
        ];
    }
}
