<?php // Message can be any object

namespace Envelope\MessageCanAnyObject;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\StampInterface;

final class TestStamp implements StampInterface
{
    public function getDummy(): string
    {
        return 'dummy';
    }
}

$envelope = new Envelope(new \stdClass());

/**
 * @param Envelope<object> $envelope
 * @psalm-suppress UnusedParam
 */
function foo(Envelope $envelope): void {};
foo($envelope);
