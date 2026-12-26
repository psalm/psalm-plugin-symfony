<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\HelperCleanHelperUntrusted;

final class Library
{
    public static function cleanLibrary(string $value): string
    {
        return $value;
    }

    public static function library(string $value): string
    {
        return $value;
    }
}
