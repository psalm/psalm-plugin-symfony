<?php // Doctrine calls the methods of the listeners in the container

namespace DoctrineListener;

// The tag of an entity listener names the method
final class EntityListenerWithMethod
{
    public function onPrePersist(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method DoctrineListener\EntityListenerWithMethod::unused"
    public function unused(): void {}
}

// The tag names only the event, and the method has its name
final class EntityListenerWithEvent
{
    public function prePersist(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method DoctrineListener\EntityListenerWithEvent::postPersist"
    public function postPersist(): void {}
}

// The tag names nothing: an entity names the class in its EntityListeners attribute, and the methods have the names of events
final class MappedEntityListener
{
    public function postLoad(): void {}
    public function preFlush(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method DoctrineListener\MappedEntityListener::unused"
    public function unused(): void {}
}

// The tag of an event listener names the event, and the method has its name
final class EventListener
{
    public function onFlush(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method DoctrineListener\EventListener::postFlush"
    public function postFlush(): void {}
}
