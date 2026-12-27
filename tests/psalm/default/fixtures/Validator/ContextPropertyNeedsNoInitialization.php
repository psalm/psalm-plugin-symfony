<?php // A constraint validator need not set $context, as Symfony does it

namespace Validator\ContextPropertyNeedsNoInitialization;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

final class CustomValidator extends ConstraintValidator
{
    public function __construct() {}

    #[\Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        $this->context->buildViolation('foo')->atPath('foo')->addViolation();
    }
}
