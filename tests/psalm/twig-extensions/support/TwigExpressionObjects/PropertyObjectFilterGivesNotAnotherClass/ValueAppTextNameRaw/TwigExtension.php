<?php

namespace TwigExpressionObjects\PropertyObjectFilterGivesNotAnotherClass\ValueAppTextNameRaw;

final class TwigExtension extends \Twig\Extension\AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new \Twig\TwigFilter('app150_text', [self::class, 'text']),
        ];
    }
    public static function text(): string { return ''; }
}
