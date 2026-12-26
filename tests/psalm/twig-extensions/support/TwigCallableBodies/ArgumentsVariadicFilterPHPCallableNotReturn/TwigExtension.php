<?php

namespace TwigCallableBodies\ArgumentsVariadicFilterPHPCallableNotReturn;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app139_first', [self::class, 'appFirst'], ['is_variadic' => true])];
    }

    public static function appFirst(string $value, string ...$parts): string
    {
        return '' === implode('', $parts) ? '' : $value;
    }
}
