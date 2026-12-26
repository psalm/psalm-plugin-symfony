<?php // The class of a form event tells the type of its data

namespace Forms\FormEventKnowsItsDataType;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PostSetDataEvent;
use Symfony\Component\Form\Event\PostSubmitEvent;
use Symfony\Component\Form\Event\PreSetDataEvent;
use Symfony\Component\Form\Event\PreSubmitEvent;
use Symfony\Component\Form\Event\SubmitEvent;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;

use function Psalm\Testing\assertType;

final class User {}

/** @extends AbstractType<User> */
final class UserType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (PreSetDataEvent $event) {
            assertType('User|null', $event->getData());
        });

        $builder->addEventListener(FormEvents::POST_SET_DATA, function (PostSetDataEvent $event) {
            assertType('User|null', $event->getData());
        });

        $builder->addEventListener(FormEvents::SUBMIT, function (SubmitEvent $event) {
            assertType('User|null', $event->getData());
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (PostSubmitEvent $event) {
            assertType('User|null', $event->getData());
        });

        // The submitted data is not transformed to a user yet
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (PreSubmitEvent $event) {
            assertType('mixed', $event->getData());
        });
    }
}
