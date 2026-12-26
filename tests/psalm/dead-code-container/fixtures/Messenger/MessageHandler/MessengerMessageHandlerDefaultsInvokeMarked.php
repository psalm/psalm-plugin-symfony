<?php // messenger.message_handler defaults to __invoke and is marked as used

namespace Messenger\MessageHandler\MessengerMessageHandlerDefaultsInvokeMarked;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class DummyHandler
{
    public function __invoke(): void
    {
    }
}
