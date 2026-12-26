<?php // FormConfigInterface::getData() will return ?T

namespace Forms\FormConfigInterface\FormConfigInterfaceGetDataWillReturnT;

use function Psalm\Testing\assertType;

final class User {}

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;

/** @extends AbstractType<User> */
final class UserType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $data = $builder->getData();
        assertType('User|null', $data);
    }
}
