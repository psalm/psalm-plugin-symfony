<?php

namespace TwigCallableBodies\TaintedArgumentMethodDeclaredTraitGoesThrough\HelperTraitEchoUntrusted;

trait HelperTrait
{
    public function traitEcho141(string $value): string
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return '';
    }
}

/**
 * @psalm-api
 */
final class Helper
{
    use HelperTrait;
}
