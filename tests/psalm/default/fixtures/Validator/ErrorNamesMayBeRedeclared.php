<?php // A constraint may give a more precise type to the $errorNames that it inherits

// psalm-tester: requires symfony/validator <7

namespace Validator\ErrorNamesMayBeRedeclared;

use Symfony\Component\Validator\Constraint;

final class CustomConstraint extends Constraint
{
    /** @var array<string, string> */
    protected static $errorNames = ['test' => 'test'];
}
