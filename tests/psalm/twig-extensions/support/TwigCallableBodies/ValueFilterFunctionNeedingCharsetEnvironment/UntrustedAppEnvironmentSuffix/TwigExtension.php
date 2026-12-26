<?php

namespace TwigCallableBodies\ValueFilterFunctionNeedingCharsetEnvironment\UntrustedAppEnvironmentSuffix;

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
            new TwigFilter('app89_environment', [self::class, 'appEnvironment'], ['needs_environment' => true]),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('app89_environment', [self::class, 'appEnvironmentFunction'], ['needs_environment' => true])];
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
