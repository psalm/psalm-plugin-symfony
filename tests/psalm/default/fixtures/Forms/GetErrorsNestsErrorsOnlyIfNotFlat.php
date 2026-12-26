<?php // getErrors() returns errors, and also iterators of them if it goes deep and does not flatten

namespace Forms\GetErrorsNestsErrorsOnlyIfNotFlat;

use Symfony\Component\Form\FormInterface;

use function Psalm\Testing\assertType;

/** @param FormInterface<mixed> $form */
function test(FormInterface $form): void
{
    assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>', $form->getErrors());
    assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>', $form->getErrors(true));
    assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>', $form->getErrors(false));
    assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>', $form->getErrors(true, true));
    assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>', $form->getErrors(false, false));
    assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>', $form->getErrors(false, true));
    foreach ($form->getErrors() as $error) {
        assertType('\Symfony\Component\Form\FormError', $error);
    }

    assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError|\Symfony\Component\Form\FormErrorIterator>', $form->getErrors(true, false));
    foreach ($form->getErrors(true, false) as $error) {
        assertType('\Symfony\Component\Form\FormError|\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError|\Symfony\Component\Form\FormErrorIterator>', $error);
    }
}
