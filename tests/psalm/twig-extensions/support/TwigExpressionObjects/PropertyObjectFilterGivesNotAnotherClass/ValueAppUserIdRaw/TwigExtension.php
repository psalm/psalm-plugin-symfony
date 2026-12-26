<?php

namespace TwigExpressionObjects\PropertyObjectFilterGivesNotAnotherClass\ValueAppUserIdRaw;

final class TwigExtension extends \Twig\Extension\AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new \Twig\TwigFilter('app151_user', [self::class, 'user']),
        ];
    }
    #[\Override]
    public function getFunctions(): array { return [new \Twig\TwigFunction('app151_user', [self::class, 'user'])]; }
    public static function user(): User { return new User(); }
}
