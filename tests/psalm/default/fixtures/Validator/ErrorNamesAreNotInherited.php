<?php // A constraint has no $errorNames since Symfony 7, unless it declares them

// psalm-tester: requires symfony/validator >=7

namespace Validator\ErrorNamesAreNotInherited;

use Symfony\Component\Validator\Constraint;

final class WithErrorNames extends Constraint
{
    /** @var array<string, string> */
    protected static $errorNames = ['test' => 'test'];
}

final class WithoutErrorNames extends Constraint
{
    public static function names(): mixed
    {
        // error: UndefinedPropertyFetch "Static property Validator\ErrorNamesAreNotInherited\WithoutErrorNames::$errorNames is not defined"
        return self::$errorNames;
    }
}
