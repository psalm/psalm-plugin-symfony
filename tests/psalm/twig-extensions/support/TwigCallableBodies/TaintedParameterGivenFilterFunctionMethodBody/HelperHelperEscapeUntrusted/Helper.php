<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBody\HelperHelperEscapeUntrusted;

/**
 * @psalm-api
 */
final class Helper
{
    public function helperEscape77(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}
