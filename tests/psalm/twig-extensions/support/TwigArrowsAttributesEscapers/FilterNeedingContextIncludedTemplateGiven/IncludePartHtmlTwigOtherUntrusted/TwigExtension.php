<?php

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateGiven\IncludePartHtmlTwigOtherUntrusted;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app71_from_context', [self::class, 'appFromContext'], ['needs_context' => true]),
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function appFromContext(array $context, string $key): string
    {
        $value = $context[$key] ?? '';

        return \is_string($value) ? $value : '';
    }
}
