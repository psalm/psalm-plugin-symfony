<?php // Depending of typehinted form event, psalm will know type of data attached

namespace Forms\FormBuilterInterface\DependingTypehintedFormEventWillKnowTypeData;

use function Psalm\Testing\assertType;

final class User {}

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;

/** @extends AbstractType<User> */
final class UserType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $form = $builder->getForm();

        $builder->create('works');
        assertType('\Symfony\Component\Form\FormInterface<User>', $form);
        $builder->create('works', CollectionType::class);

        // error: InvalidArgument "Argument 2 of Symfony\Component\Form\FormBuilderInterface::create expects class-string<Symfony\Component\Form\FormTypeInterface>|null, but stdClass::class provided"
        $builder->create('fails', \stdClass::class);
    }
}
