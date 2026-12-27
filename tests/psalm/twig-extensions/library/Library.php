<?php

/** Stands for a class of a package: psalm.xml ignores this directory, so Psalm does not analyze the bodies */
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

    public static function cleanByName(string $value): string
    {
        return $value;
    }
}
