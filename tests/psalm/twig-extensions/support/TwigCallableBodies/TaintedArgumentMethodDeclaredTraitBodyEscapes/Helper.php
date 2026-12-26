<?php

namespace TwigCallableBodies\TaintedArgumentMethodDeclaredTraitBodyEscapes;

trait HelperTrait
{
    public function traitEscape142(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}

/**
 * @psalm-api
 */
final class Helper
{
    use HelperTrait;
}
