<?php

namespace TwigCallableBodies\TaintedValueGivenFilterFunctionBodyEscapesNot;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app106_log', [self::class, 'appLog'], ['is_safe' => ['html']])];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app106_log', [self::class, 'appLog'], ['is_safe' => ['html']])];
    }

    public static function appLog(string $value, string $message = '', string $file = 'app.log'): string
    {
        file_put_contents($file, $message);

        return htmlspecialchars($value, ENT_QUOTES);
    }
}
