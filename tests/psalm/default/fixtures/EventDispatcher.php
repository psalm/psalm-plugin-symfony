<?php // dispatch() returns the event it is given

namespace EventDispatcher;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function Psalm\Testing\assertType;

final class Event {}

function test(EventDispatcherInterface $dispatcher, Event $event): void
{
    assertType('Event', $dispatcher->dispatch($event, 'name'));
}
