<?php

namespace TwigCallableBodies\ParameterSinkConditionalLiteralArgumentFilter\SqlTaintedSqlDetectedTainted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('app126_run', [self::class, 'appRun'])];
    }

    /**
     * @psalm-taint-sink ($kind is 'shell' ? 'shell' : 'sql') $command
     */
    public static function appRun(string $command, string $kind): string
    {
        return '' === $command ? '' : $kind;
    }
}
