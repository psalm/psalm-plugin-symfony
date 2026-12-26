<?php // ConstraintViolationListInterface is a Traversable with int key and ConstraintViolationInterface value

namespace Validator\ConstraintViolationListInterface\ConstraintViolationListInterfaceTraversable;

use Symfony\Component\Validator\ConstraintViolationListInterface;

use function Psalm\Testing\assertType;

function run(ConstraintViolationListInterface $list): void
{
    foreach ($list as $key => $value) {
        echo $key;
        assertType('int', $key);
        assertType('\Symfony\Component\Validator\ConstraintViolationInterface', $value);
    }
}
