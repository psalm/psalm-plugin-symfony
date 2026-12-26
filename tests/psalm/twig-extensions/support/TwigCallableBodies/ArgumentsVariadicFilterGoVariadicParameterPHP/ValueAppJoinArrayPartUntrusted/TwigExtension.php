<?php

namespace TwigCallableBodies\ArgumentsVariadicFilterGoVariadicParameterPHP\ValueAppJoinArrayPartUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app136_join_array', [self::class, 'appJoinArray'], ['is_variadic' => true]),
        ];
    }

    /**
     * @param array<string> $parts
     */
    public static function appJoinArray(string $value, array $parts = []): string
    {
        return $value.implode('', $parts);
    }
}
