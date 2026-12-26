<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\AppCleanUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app157_clean', [self::class, 'cleanStatic'])];
    }

    public static function cleanStatic(string $value): string
    {
        return $value;
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
