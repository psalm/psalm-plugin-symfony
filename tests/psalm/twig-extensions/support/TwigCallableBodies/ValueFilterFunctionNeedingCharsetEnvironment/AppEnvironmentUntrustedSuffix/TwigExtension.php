<?php

namespace TwigCallableBodies\ValueFilterFunctionNeedingCharsetEnvironment\AppEnvironmentUntrustedSuffix;

use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app92_environment', [self::class, 'appEnvironment'], ['needs_environment' => true]),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app92_environment', [self::class, 'appEnvironmentFunction'], ['needs_environment' => true])];
    }

    public static function appEnvironment(Environment $environment, string $value, string $suffix): string
    {
        return '' === $environment->getCharset() || '' === $value ? '' : $suffix;
    }

    public static function appEnvironmentFunction(Environment $environment, string $value, string $suffix): string
    {
        return '' === $environment->getCharset() || '' === $value ? '' : $suffix;
    }
}
