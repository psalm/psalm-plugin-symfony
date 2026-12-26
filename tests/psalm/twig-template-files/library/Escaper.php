<?php

namespace Library;

/** Only Extension names this class: no fixture, and no service of the container */
final class Escaper
{
    /**
     * @psalm-taint-escape html
     * @psalm-taint-escape has_quotes
     */
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}
