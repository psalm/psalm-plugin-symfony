<?php // doctrine.orm.entity_listener tag without a method calls the method named after the event

namespace Doctrine\EntityListener\DoctrineOrmEntityListenerTagWithoutMethod;

final class NamedListener
{
    public function prePersist(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method Doctrine\EntityListener\DoctrineOrmEntityListenerTagWithoutMethod\NamedListener::postPersist"
    public function postPersist(): void {}
}

// registered by the #[EntityListeners] mapping of an entity
final class MappedListener
{
    public function postLoad(): void {}
    public function preFlush(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method Doctrine\EntityListener\DoctrineOrmEntityListenerTagWithoutMethod\MappedListener::unusedMethod"
    public function unusedMethod(): void {}
}
