<?php // Depending of typehinted form event, psalm will know type of data attached

namespace Forms\FormConfigBuilterInterface\DependingTypehintedFormEventWillKnowTypeData;

use function Psalm\Testing\assertType;

final class User {}

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Event\{PreSubmitEvent, PreSetDataEvent, PostSetDataEvent, SubmitEvent, PostSubmitEvent};
use Symfony\Component\Form\FormEvents;

/** @extends AbstractType<User> */
final class UserType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function(\Symfony\Component\Form\Event\PreSetDataEvent $event) {
            $presetData = $event->getData();
            assertType('User|null', $presetData);
        });

        $builder->addEventListener(FormEvents::POST_SET_DATA, function(\Symfony\Component\Form\Event\PostSetDataEvent $event) {
            $postSetData = $event->getData();
            assertType('User|null', $postSetData);
        });

        $builder->addEventListener(FormEvents::PRE_SUBMIT, function(\Symfony\Component\Form\Event\PreSubmitEvent $event) {
            // error: MixedAssignment "Unable to determine the type that $preSubmitData is being assigned to"
            $preSubmitData = $event->getData();
            assertType('mixed', $preSubmitData);
        });

        $builder->addEventListener(FormEvents::SUBMIT, function(\Symfony\Component\Form\Event\SubmitEvent $event) {
            $submitData = $event->getData();
            assertType('User|null', $submitData);
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, function(\Symfony\Component\Form\Event\PostSubmitEvent $event) {
            $postSubmitData = $event->getData();
            assertType('User|null', $postSubmitData);
        });

        $config = $builder->getFormConfig();
        assertType('\Symfony\Component\Form\FormConfigInterface<User>', $config);
    }
}
