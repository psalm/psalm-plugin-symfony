<?php // FormInterface test

namespace Forms\FormInterface\FormInterfaceTest;

use function Psalm\Testing\assertType;

final class User {}

use Symfony\Component\Form\FormInterface;

/** @psalm-var FormInterface<User> $form */

$data = $form->getData();

$view = $form->createView();
assertType('User|null', $data);
assertType('\Symfony\Component\Form\FormView<User>', $view);
