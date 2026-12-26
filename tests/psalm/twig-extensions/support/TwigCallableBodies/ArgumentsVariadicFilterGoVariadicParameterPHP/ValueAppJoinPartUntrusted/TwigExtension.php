<?php

namespace TwigCallableBodies\ArgumentsVariadicFilterGoVariadicParameterPHP\ValueAppJoinPartUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app135_join', [self::class, 'appJoin'], ['is_variadic' => true]),
        ];
    }

    public static function appJoin(string $value, string ...$parts): string
    {
        return $value.implode('', $parts);
    }
}
