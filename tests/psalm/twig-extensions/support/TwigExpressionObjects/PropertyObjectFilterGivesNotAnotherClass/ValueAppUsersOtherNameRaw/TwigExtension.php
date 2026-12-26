<?php

namespace TwigExpressionObjects\PropertyObjectFilterGivesNotAnotherClass\ValueAppUsersOtherNameRaw;

/** @psalm-api */
final class Title { public string $name = ''; }

final class TwigExtension extends \Twig\Extension\AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new \Twig\TwigFilter('app148_users', [self::class, 'users']),
        ];
    }
    /** @return array{first: User, other: Title} */
    public static function users(): array { return ['first' => new User(), 'other' => new Title()]; }
}
