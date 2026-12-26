<?php // FormView test

namespace Forms\FormView\FormViewTest;

use function Psalm\Testing\assertType;

final class User {}

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\FormInterface;

/** @extends AbstractType<User> */
final class UserType extends AbstractType
{
    #[\Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $parentView = $view->parent;

        $children = $view->children;
        assertType('FormView|null', $parentView);

        $viewData = $view->vars['value'];
        assertType('array<int|string, FormView>', $children);

        // assert no errors
        $view->vars['random'] = new \stdClass();
        assertType('User|null', $viewData);

        $attr = $view->vars['attr'];
        $view->vars['attr']['placeholder'] = 'test';
        assertType('array<array-key, mixed>', $attr);
        $savedValue = $view->vars['attr']['placeholder'];
        $view->vars['attr'][0] = 'integer keys are kept by Symfony';

        // keys populated by other form types are not listed, but stay readable
        // error: MixedAssignment "Unable to determine the type that $fullName is being assigned to"
        $fullName = $view->vars['full_name'];
        assertType('mixed', $fullName);
    }
}
