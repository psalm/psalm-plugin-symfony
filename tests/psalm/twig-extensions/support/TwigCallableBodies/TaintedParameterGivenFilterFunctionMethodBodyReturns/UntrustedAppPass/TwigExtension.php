<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBodyReturns\UntrustedAppPass;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app78_pass', [self::class, 'appPass'])];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app78_pass', [self::class, 'appPass'])];
    }

    public static function appPass(string $value): string
    {
        $passed = trim($value);

        return $passed;
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
