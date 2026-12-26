<?php

namespace TwigCallableBodies\ValueFilterFunctionNeedingCharsetEnvironment\UntrustedAppContextSuffix;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app90_context', [self::class, 'appContext'], ['needs_context' => true]),
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function appContext(array $context, string $value, string $suffix): string
    {
        return [] === $context || '' === $value ? '' : $suffix;
    }
}
