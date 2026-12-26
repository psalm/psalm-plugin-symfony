<?php

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsEveryXXAppSink;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app25_sink', [self::class, 'appSink']),
        ];
    }

    public static function appSink(string $value): string
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return '';
    }
}
