<?php

namespace TwigArrowsAttributesEscapers\EscapingCustomStrategyGoesThroughPHPCallable\AppEscaperPassThrough;

/**
 * @psalm-api
 */
final class Escaper
{
    public static function passThrough60(string $value, string $charset): string
    {
        return $charset !== '' ? $value : '';
    }
}
