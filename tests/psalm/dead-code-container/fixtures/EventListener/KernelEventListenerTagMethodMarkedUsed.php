<?php // kernel.event_listener tag method is marked as used

namespace EventListener\KernelEventListenerTagMethodMarkedUsed;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class ResponseListener
{
    #[AsEventListener]
    public function onResponse(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method EventListener\KernelEventListenerTagMethodMarkedUsed\ResponseListener::unusedMethod"
    public function unusedMethod(): void {}
}
