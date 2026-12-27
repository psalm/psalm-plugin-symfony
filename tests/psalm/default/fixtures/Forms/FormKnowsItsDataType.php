<?php // The data of a form has the type that its form type declares, or is null

namespace Forms\FormKnowsItsDataType;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

use function Psalm\Testing\assertType;

final class User {}

/** @extends AbstractType<User> */
final class UserType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        assertType('User|null', $builder->getData());
        assertType('FormInterface<User>', $builder->getForm());
        assertType('\Symfony\Component\Form\FormConfigInterface<User>', $builder->getFormConfig());
    }

    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        assertType('User|null', $form->getData());
        assertType('User|null', $view->vars['value']);
    }

    #[\Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        assertType('User|null', $form->getData());
        assertType('User|null', $view->vars['value']);
    }
}

/** @extends AbstractTypeExtension<User> */
final class UserTypeExtension extends AbstractTypeExtension
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        assertType('User|null', $builder->getData());
    }

    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        assertType('User|null', $form->getData());
        assertType('User|null', $view->vars['value']);
    }

    #[\Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        assertType('User|null', $form->getData());
        assertType('User|null', $view->vars['value']);
    }

    #[\Override]
    public static function getExtendedTypes(): iterable
    {
        yield UserType::class;
    }
}

/**
 * @param FormInterface<User> $interface
 * @param Form<User> $form
 */
function test(FormInterface $interface, Form $form): void
{
    assertType('User|null', $interface->getData());
    assertType('FormView<User>', $interface->createView());

    assertType('User|null', $form->getData());
    assertType('FormView<User>', $form->createView());
}
