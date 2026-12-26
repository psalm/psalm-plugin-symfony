<?php

namespace TwigArrowsAttributesEscapers\AttributeLiteralNameNotGiveWhatMethodNames;

/**
 * @psalm-api
 */
final class Helper
{
    public function helperEscape43(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}
