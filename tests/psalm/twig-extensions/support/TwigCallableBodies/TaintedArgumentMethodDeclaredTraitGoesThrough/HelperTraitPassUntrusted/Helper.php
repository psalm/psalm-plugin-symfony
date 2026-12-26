<?php

namespace TwigCallableBodies\TaintedArgumentMethodDeclaredTraitGoesThrough\HelperTraitPassUntrusted;

trait HelperTrait
{
    public function traitPass140(string $value): string
    {
        $passed = trim($value);

        return $passed;
    }
}

/**
 * @psalm-api
 */
final class Helper
{
    use HelperTrait;
}
