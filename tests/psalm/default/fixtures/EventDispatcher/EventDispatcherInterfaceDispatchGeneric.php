<?php // EventDispatcherInterface::dispatch() is generic

namespace EventDispatcher\EventDispatcherInterfaceDispatchGeneric;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class Foo
{
    public function test(EventDispatcherInterface $dispatcher, Foo $object): Foo
    {
        return $dispatcher->dispatch($object, 'foo');
    }
}
