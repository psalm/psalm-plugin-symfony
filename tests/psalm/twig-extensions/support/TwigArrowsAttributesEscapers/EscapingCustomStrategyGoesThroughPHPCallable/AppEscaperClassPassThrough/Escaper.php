<?php

namespace TwigArrowsAttributesEscapers\EscapingCustomStrategyGoesThroughPHPCallable\AppEscaperClassPassThrough;

/**
 * @psalm-api
 */
final class Escaper
{
    public static function passThrough59(string $value, string $charset): string
    {
        return $charset !== '' ? $value : '';
    }
}
