<?php // A list of violations has integer keys and violations as values

namespace Validator\ListIteratesOverViolations;

use Symfony\Component\Validator\ConstraintViolationListInterface;

use function Psalm\Testing\assertType;

function show(ConstraintViolationListInterface $violations): void
{
    foreach ($violations as $key => $violation) {
        assertType('int', $key);
        assertType('\Symfony\Component\Validator\ConstraintViolationInterface', $violation);
    }
}
