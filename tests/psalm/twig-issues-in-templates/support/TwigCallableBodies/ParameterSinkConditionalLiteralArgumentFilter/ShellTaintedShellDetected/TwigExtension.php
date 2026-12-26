<?php

namespace TwigCallableBodies\ParameterSinkConditionalLiteralArgumentFilter\ShellTaintedShellDetected;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app125_run', [self::class, 'appRun'])];
    }

    /**
     * @psalm-taint-sink ($kind is 'shell' ? 'shell' : 'sql') $command
     */
    public static function appRun(string $command, string $kind): string
    {
        return '' === $command ? '' : $kind;
    }
}
