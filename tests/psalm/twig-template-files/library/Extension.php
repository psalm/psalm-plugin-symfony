<?php

namespace Library;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class Extension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('escape_in_library', [Escaper::class, 'escape']),
            new TwigFilter('upper_in_closure', static fn (string $value): string => strtoupper($value)),
        ];
    }
}
