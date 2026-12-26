<?php // messenger.message_handler method is marked as used

namespace Messenger\MessageHandler\MessengerMessageHandlerMethodMarkedUsed;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;

final class DummyHandler
{
    #[AsMessageHandler]
    public function onEvent(): void
    {
    }

    // error: PossiblyUnusedMethod "Cannot find any calls to method Messenger\MessageHandler\MessengerMessageHandlerMethodMarkedUsed\DummyHandler::unused"
    public function unused(): void {}
}
