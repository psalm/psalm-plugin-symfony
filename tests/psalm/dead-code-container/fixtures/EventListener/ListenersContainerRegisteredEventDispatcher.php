<?php // listeners that the container registered on an event dispatcher are marked as used

namespace EventListener\ListenersContainerRegisteredEventDispatcher;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class Subscriber implements EventSubscriberInterface
{
    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return ['kernel.request' => 'onRequest'];
    }

    public function onRequest(): void {}
    public function onLogin(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method EventListener\ListenersContainerRegisteredEventDispatcher\Subscriber::unused"
    public function unused(): void {}
}
