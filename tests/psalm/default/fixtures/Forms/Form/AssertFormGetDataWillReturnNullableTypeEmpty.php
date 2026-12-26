<?php // Assert that Form::getData() will return nullable type (empty_data failure)

namespace Forms\Form\AssertFormGetDataWillReturnNullableTypeEmpty;

use function Psalm\Testing\assertType;

final class User {}

use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormView;

/** @psalm-var Form<User> $form */

$view = $form->createView();
assertType('FormView<User>', $view);
