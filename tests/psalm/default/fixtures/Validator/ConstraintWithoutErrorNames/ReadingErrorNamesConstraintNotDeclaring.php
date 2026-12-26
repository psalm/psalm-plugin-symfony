<?php // Reading $errorNames of a constraint not declaring it

// psalm-tester: requires symfony/validator >=7

namespace Validator\ConstraintWithoutErrorNames\ReadingErrorNamesConstraintNotDeclaring;

use Symfony\Component\Validator\Constraint;

final class CustomConstraint extends Constraint
{
    public static function names(): mixed
    {
        // error: UndefinedPropertyFetch "Static property Validator\ConstraintWithoutErrorNames\ReadingErrorNamesConstraintNotDeclaring\CustomConstraint::$errorNames is not defined"
        return self::$errorNames;
    }
}
