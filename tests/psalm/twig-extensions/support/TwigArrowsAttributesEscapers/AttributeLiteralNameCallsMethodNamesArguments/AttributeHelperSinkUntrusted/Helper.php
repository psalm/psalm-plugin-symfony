<?php

namespace TwigArrowsAttributesEscapers\AttributeLiteralNameCallsMethodNamesArguments\AttributeHelperSinkUntrusted;

/**
 * @psalm-api
 */
final class Helper
{
    public function sink42(string $value): string
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return '';
    }
}
