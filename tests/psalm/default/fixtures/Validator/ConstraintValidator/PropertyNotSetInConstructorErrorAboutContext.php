<?php // PropertyNotSetInConstructor error about $context is not raised

namespace Validator\ConstraintValidator\PropertyNotSetInConstructorErrorAboutContext;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

final class CustomValidator extends ConstraintValidator
{
    public function __construct() {}

    #[\Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        if ($value) {
            $this->context
                ->buildViolation('foo')
                ->atPath('foo')
                ->addViolation();
        }
    }
}
