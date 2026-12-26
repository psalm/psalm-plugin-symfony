<?php

namespace TwigCallableBodies\TaintedArgumentFilterFunctionMethodGivenSink\ValueAppLogMessageUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app101_log', [self::class, 'appLog'], ['is_safe' => ['html']])];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app101_log', [self::class, 'appLog'], ['is_safe' => ['html']])];
    }

    public static function appLog(string $value, string $message = '', string $file = 'app.log'): string
    {
        file_put_contents($file, $message); // error: TaintedFile

        return htmlspecialchars($value, ENT_QUOTES);
    }
}

/**
 * @psalm-api
 */
final class Helper
{
}
