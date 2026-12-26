<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionTestMethod\IfUntrustedAppEchoedH1ShownH1;

use Twig\Extension\AbstractExtension;
use Twig\TwigTest;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getTests(): array
    {
        return [new TwigTest('app84_echoed', [self::class, 'appEchoed'])];
    }

    public static function appEchoed(string $value): bool
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return true;
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
