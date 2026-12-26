<?php

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsSomeXXAppSink;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app24_sink', [self::class, 'appSink']),
        ];
    }

    public static function appSink(string $value): string
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return '';
    }
}
