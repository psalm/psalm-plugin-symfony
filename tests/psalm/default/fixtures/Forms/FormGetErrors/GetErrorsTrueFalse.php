<?php // getErrors with (true, false)

namespace Forms\FormGetErrors\GetErrorsTrueFalse;

use Symfony\Component\Form\FormInterface;

use function Psalm\Testing\assertType;

/** @param FormInterface<mixed> $form */
function foo(FormInterface $form): array
{
    $messages = [];

    foreach ($form->getErrors(true, false) as $error7) {
        // error: MixedAssignment "Unable to determine the type of this assignment"
        // error: PossiblyUndefinedMethod "Method Symfony\Component\Form\FormErrorIterator::getMessage does not exist"
        $messages[] = $error7->getMessage();
        assertType('\Symfony\Component\Form\FormError|\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError|\Symfony\Component\Form\FormErrorIterator>', $error7);
    }

    return $messages;
}
