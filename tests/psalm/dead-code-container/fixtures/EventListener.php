<?php // The event dispatcher calls the methods of the listeners in the container

namespace EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;

// The tag names the method
final class WithMethod
{
    public function onResponse(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method EventListener\WithMethod::unused"
    public function unused(): void {}
}

// The tag names only the event, which gives the name of the method
final class WithEvent
{
    public function onKernelFinishRequest(): void {}
    public function onSecurityAuthenticationSuccess(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method EventListener\WithEvent::unused"
    public function unused(): void {}
}

// The class has no method with that name, so the dispatcher calls __invoke()
final class InvokableWithEvent
{
    public function __invoke(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method EventListener\InvokableWithEvent::onKernelResponse"
    public function onKernelResponse(): void {}
}

// The tag names nothing
final class Invokable
{
    // error: UnusedParam "Param #1 is never referenced in this method"
    public function __invoke(RequestEvent $event): void {}
}

// The container adds the listeners of a subscriber to the dispatcher of the events, for onLogin() to another one
final class Subscriber implements EventSubscriberInterface
{
    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return ['kernel.request' => 'onRequest'];
    }

    public function onRequest(): void {}
    public function onLogin(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method EventListener\Subscriber::unused"
    public function unused(): void {}
}
