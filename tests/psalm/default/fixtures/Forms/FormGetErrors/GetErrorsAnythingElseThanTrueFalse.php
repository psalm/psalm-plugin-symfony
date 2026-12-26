<?php // getErrors with anything else than (true, false)

namespace Forms\FormGetErrors\GetErrorsAnythingElseThanTrueFalse;

use Symfony\Component\Form\FormInterface;

/** @param FormInterface<mixed> $form */
function foo(FormInterface $form): array
{
    $messages = [];

    foreach ($form->getErrors() as $error1) {
        $messages[] = $error1->getMessage();
    }

    foreach ($form->getErrors(true) as $error2) {
        $messages[] = $error2->getMessage();
    }

    foreach ($form->getErrors(false) as $error3) {
        $messages[] = $error3->getMessage();
    }

    foreach ($form->getErrors(true, true) as $error4) {
        $messages[] = $error4->getMessage();
    }

    foreach ($form->getErrors(false, false) as $error5) {
        $messages[] = $error5->getMessage();
    }

    foreach ($form->getErrors(false, true) as $error6) {
        $messages[] = $error6->getMessage();
    }

    return $messages;
}
