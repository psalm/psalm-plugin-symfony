<?php

namespace TwigCallableBodies\ValueFilterFunctionNeedingCharsetEnvironment\UntrustedAppAllSuffix;

use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app91_all', [self::class, 'appAll'], ['needs_charset' => true, 'needs_environment' => true, 'needs_context' => true]),
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function appAll(string $charset, Environment $environment, array $context, string $value, string $suffix): string
    {
        return '' === $charset || '' === $environment->getCharset() || [] === $context || '' === $value ? '' : $suffix;
    }
}
