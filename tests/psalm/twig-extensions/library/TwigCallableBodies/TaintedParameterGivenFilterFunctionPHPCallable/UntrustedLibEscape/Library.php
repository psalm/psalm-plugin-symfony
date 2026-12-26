<?php

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHPCallable\UntrustedLibEscape;

final class Library
{
    public static function pass(string $value): string
    {
        return $value;
    }

    /**
     * @psalm-taint-escape html
     * @psalm-taint-escape has_quotes
     */
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}
