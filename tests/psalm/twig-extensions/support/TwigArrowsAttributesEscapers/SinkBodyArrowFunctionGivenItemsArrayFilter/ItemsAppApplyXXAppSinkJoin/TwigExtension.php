<?php

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsAppApplyXXAppSinkJoin;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app26_sink', [self::class, 'appSink']),
            new TwigFilter('app26_apply', [self::class, 'appApply']),
        ];
    }

    public static function appSink(string $value): string
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return '';
    }

    /**
     * @param list<string>             $values
     * @param \Closure(string): string $arrow
     *
     * @return list<string>
     */
    public static function appApply(array $values, \Closure $arrow): array
    {
        return array_map($arrow, $values);
    }
}
