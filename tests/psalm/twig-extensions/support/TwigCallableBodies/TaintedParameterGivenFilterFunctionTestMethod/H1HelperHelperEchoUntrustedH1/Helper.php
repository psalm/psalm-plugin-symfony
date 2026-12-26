<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionTestMethod\H1HelperHelperEchoUntrustedH1;

/**
 * @psalm-api
 */
final class Helper
{
    public function helperEcho83(string $value): string
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return '';
    }
}
