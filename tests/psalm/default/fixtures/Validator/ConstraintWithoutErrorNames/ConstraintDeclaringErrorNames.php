<?php // A constraint declaring $errorNames

// psalm-tester: requires symfony/validator >=7

namespace Validator\ConstraintWithoutErrorNames\ConstraintDeclaringErrorNames;

use Symfony\Component\Validator\Constraint;

final class CustomConstraint extends Constraint
{
    /**
     * @var array<string, string>
     */
    protected static $errorNames = [
        'test' => 'test',
    ];
}
