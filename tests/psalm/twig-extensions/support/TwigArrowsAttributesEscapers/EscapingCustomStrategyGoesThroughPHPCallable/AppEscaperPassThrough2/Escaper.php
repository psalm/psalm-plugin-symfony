<?php

namespace TwigArrowsAttributesEscapers\EscapingCustomStrategyGoesThroughPHPCallable\AppEscaperPassThrough2;

/**
 * @psalm-api
 */
final class Escaper
{
    public static function passThrough61(string $value, string $charset): string
    {
        return $charset !== '' ? $value : '';
    }
}
