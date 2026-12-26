<?php

namespace TwigCallableBodies\ValueFilterFunctionNeedingCharsetEnvironment\UntrustedAppCharsetSuffix;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app88_charset', [self::class, 'appCharset'], ['needs_charset' => true]),
        ];
    }

    public static function appCharset(string $charset, string $value, string $suffix): string
    {
        return '' === $charset || '' === $value ? '' : $suffix;
    }
}
