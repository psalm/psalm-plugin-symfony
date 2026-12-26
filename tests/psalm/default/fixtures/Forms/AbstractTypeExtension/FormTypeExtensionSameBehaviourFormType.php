<?php // FormTypeExtension has same behaviour as FormType

namespace Forms\AbstractTypeExtension\FormTypeExtensionSameBehaviourFormType;

use function Psalm\Testing\assertType;

final class User {}

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormBuilderInterface;

/** @extends AbstractType<User> */
final class UserType extends AbstractType {}

/** @extends AbstractTypeExtension<User> */
final class UserTypeExtension extends AbstractTypeExtension
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $buildFormUser = $builder->getData();
        assertType('User|null', $buildFormUser);
    }

    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $buildViewUser = $form->getData();
        assertType('User|null', $buildViewUser);
    }

    #[\Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $finishViewUser = $form->getData();
        assertType('User|null', $finishViewUser);
    }

    #[\Override]
    public static function getExtendedTypes(): iterable
    {
        yield UserType::class;
    }
}
