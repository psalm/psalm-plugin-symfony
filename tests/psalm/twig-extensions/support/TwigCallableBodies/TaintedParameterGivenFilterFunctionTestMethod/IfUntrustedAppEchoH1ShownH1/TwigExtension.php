<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionTestMethod\IfUntrustedAppEchoH1ShownH1;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app85_echo', [self::class, 'appEcho'])];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app85_echo', [self::class, 'appEcho'])];
    }

    public static function appEcho(string $value): string
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return '';
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
