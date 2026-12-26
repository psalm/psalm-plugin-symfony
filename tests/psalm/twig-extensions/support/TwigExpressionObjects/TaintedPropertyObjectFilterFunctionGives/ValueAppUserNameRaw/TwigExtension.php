<?php

namespace TwigExpressionObjects\TaintedPropertyObjectFilterFunctionGives\ValueAppUserNameRaw;

final class TwigExtension extends \Twig\Extension\AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new \Twig\TwigFilter('app143_user', [self::class, 'user']),
        ];
    }
    #[\Override]
    public function getFunctions(): array { return [new \Twig\TwigFunction('app143_user', [self::class, 'user'])]; }
    public static function user(): User { return new User(); }
}
