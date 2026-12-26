<?php

namespace TwigExpressionObjects\PHPBuiltinFilterLibraryReturningScalarNotGive;

final class TwigExtension extends \Twig\Extension\AbstractExtension
{
    #[\Override]
    public function getFilters(): array { return [new \Twig\TwigFilter('app152_crc32', 'crc32')]; }
}
