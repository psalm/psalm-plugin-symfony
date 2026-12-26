<?php

namespace TwigTaintHandlers\TaintedValueGivenFilterMethodPHPCallNoPlugin\UntrustedAppLibrary;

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
