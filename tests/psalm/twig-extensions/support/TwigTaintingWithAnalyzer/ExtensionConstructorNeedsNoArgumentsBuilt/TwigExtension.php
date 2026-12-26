<?php

namespace TwigTaintingWithAnalyzer\ExtensionConstructorNeedsNoArgumentsBuilt;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * @psalm-pure
 */
final class Escaper
{
}

final class TwigExtension extends AbstractExtension
{
    public function __construct(private ?Escaper $escaper = null)
    {
    }

    #[\Override]
    public function getFilters(): array
    {
        if (null === $this->escaper) {
            $this->escaper = new Escaper();
        }

        return [new TwigFilter('app186_escape', [self::class, 'escape'])];
    }

    /**
     * @psalm-pure
     * @psalm-taint-escape html
     * @psalm-taint-escape has_quotes
     */
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}
