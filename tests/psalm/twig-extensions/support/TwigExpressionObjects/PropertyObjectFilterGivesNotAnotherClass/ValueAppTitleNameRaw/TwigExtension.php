<?php

namespace TwigExpressionObjects\PropertyObjectFilterGivesNotAnotherClass\ValueAppTitleNameRaw;

/** @psalm-api */
final class Title { public string $name = ''; }

final class TwigExtension extends \Twig\Extension\AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new \Twig\TwigFilter('app147_title', [self::class, 'title']),
        ];
    }
    public static function title(): Title { return new Title(); }
}
