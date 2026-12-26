<?php

namespace TwigTaintingWithAnalyzer\ExtensionConstructorFailsWithoutServicesBuilt;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    public function __construct(?\Stringable $prefix = null)
    {
        if (null === $prefix) {
            throw new \LogicException('The prefix service is missing.');
        }
    }

    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app187_escape', [self::class, 'escape'])];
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
