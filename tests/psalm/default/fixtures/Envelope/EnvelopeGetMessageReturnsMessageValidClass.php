<?php // Envelope::getMessage returns a message of a valid class

namespace Envelope\EnvelopeGetMessageReturnsMessageValidClass;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\StampInterface;

use function Psalm\Testing\assertType;

final class TestStamp implements StampInterface
{
    public function getDummy(): string
    {
        return 'dummy';
    }
}

$envelope = new Envelope(new \stdClass());

$message = $envelope->getMessage();
assertType('\stdClass', $message);
