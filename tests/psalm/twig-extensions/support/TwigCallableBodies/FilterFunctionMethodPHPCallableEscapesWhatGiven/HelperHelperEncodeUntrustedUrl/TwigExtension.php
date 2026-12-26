<?php

namespace TwigCallableBodies\FilterFunctionMethodPHPCallableEscapesWhatGiven\HelperHelperEncodeUntrustedUrl;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('*_encoded123', [self::class, 'appEncoded']),
        ];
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
    /**
     * @psalm-taint-escape ($strategy is 'html' ? 'html'|'has_quotes' : null)
     */
    public function helperEncode123(string $value, string $strategy = 'html'): string
    {
        return 'html' === $strategy ? htmlspecialchars($value, ENT_QUOTES) : $value;
    }
}
