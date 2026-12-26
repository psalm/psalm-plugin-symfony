<?php

namespace TwigCallableBodies\FilterFunctionMethodPHPCallableEscapesWhatGiven\UntrustedAppEncodeStrategy;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app119_encode', [self::class, 'appEncode']),
            new TwigFilter('*_encoded119', [self::class, 'appEncoded']),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app119_encode', [self::class, 'appEncode'])];
    }

    /**
     * @psalm-taint-escape ($strategy is 'html' ? 'html'|'has_quotes' : null)
     */
    public static function appEncode(string $value, string $strategy = 'html'): string
    {
        return 'html' === $strategy ? htmlspecialchars($value, ENT_QUOTES) : $value;
    }

    /**
     * @psalm-taint-escape ($strategy is 'html' ? 'html'|'has_quotes' : null)
     */
    public static function appEncoded(string $strategy, string $value): string
    {
        return 'html' === $strategy ? htmlspecialchars($value, ENT_QUOTES) : $value;
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
