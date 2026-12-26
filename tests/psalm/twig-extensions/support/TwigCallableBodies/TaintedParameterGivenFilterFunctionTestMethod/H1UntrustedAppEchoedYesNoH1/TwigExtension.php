<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionTestMethod\H1UntrustedAppEchoedYesNoH1;

use Twig\Extension\AbstractExtension;
use Twig\TwigTest;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getTests(): array
    {
        return [new TwigTest('app86_echoed', [self::class, 'appEchoed'])];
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
