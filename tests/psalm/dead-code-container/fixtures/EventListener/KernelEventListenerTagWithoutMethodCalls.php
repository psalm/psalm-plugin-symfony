<?php // kernel.event_listener tag without a method calls the method named after the event, or __invoke

namespace EventListener\KernelEventListenerTagWithoutMethodCalls;

final class NamedListener
{
    public function onKernelFinishRequest(): void {}
    public function onSecurityAuthenticationSuccess(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method EventListener\KernelEventListenerTagWithoutMethodCalls\NamedListener::unused"
    public function unused(): void {}
}

final class InvokableListener
{
    public function __invoke(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method EventListener\KernelEventListenerTagWithoutMethodCalls\InvokableListener::onKernelResponse"
    public function onKernelResponse(): void {}
}

final class TypedListener
{
    // error: UnusedParam "Param #1 is never referenced in this method"
    public function __invoke(\Symfony\Component\HttpKernel\Event\RequestEvent $event): void {}
}
