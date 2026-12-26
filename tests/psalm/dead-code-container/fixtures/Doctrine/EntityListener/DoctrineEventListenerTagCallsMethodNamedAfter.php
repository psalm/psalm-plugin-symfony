<?php // doctrine.event_listener tag calls the method named after the event

namespace Doctrine\EntityListener\DoctrineEventListenerTagCallsMethodNamedAfter;

final class FlushListener
{
    public function onFlush(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method Doctrine\EntityListener\DoctrineEventListenerTagCallsMethodNamedAfter\FlushListener::postFlush"
    public function postFlush(): void {}
}
