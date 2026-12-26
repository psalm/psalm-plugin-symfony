<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBodyReturns\HelperHelperPassUntrusted;

/**
 * @psalm-api
 */
final class Helper
{
    public function helperPass80(string $value): string
    {
        return trim($value);
    }
}
