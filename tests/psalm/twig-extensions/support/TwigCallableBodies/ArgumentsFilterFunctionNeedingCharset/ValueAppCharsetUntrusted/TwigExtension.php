<?php

namespace TwigCallableBodies\ArgumentsFilterFunctionNeedingCharset\ValueAppCharsetUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app94_charset', [self::class, 'appCharset'], ['needs_charset' => true]),
        ];
    }

    public static function appCharset(string $charset, string $value, string $suffix): string
    {
        return '' === $charset || '' === $value ? '' : $suffix;
    }
}
