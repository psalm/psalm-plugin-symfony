<?php

namespace TwigCallableBodies\ArgumentsVariadicFilterGoVariadicParameterPHP\UntrustedAppFirstPart;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app138_first', [self::class, 'appFirst'], ['is_variadic' => true]),
        ];
    }

    public static function appFirst(string $value, string ...$parts): string
    {
        return '' === implode('', $parts) ? '' : $value;
    }
}
