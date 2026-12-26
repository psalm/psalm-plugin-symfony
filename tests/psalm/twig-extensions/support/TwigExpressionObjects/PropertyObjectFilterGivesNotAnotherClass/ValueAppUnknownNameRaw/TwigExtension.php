<?php

namespace TwigExpressionObjects\PropertyObjectFilterGivesNotAnotherClass\ValueAppUnknownNameRaw;

final class TwigExtension extends \Twig\Extension\AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new \Twig\TwigFilter('app149_unknown', [self::class, 'unknown']),
        ];
    }
    /** @psalm-suppress MissingReturnType */
    public static function unknown() { return new User(); }
}
