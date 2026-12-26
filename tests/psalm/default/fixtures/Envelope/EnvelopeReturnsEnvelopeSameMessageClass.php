<?php // Envelope::with returns an envelope with the same message class

namespace Envelope\EnvelopeReturnsEnvelopeSameMessageClass;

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

$newEnvelope = $envelope->with();
assertType('Envelope<\stdClass>', $newEnvelope);
