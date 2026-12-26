<?php // Envelope::withoutAll returns an envelope with the same message class

namespace Envelope\EnvelopeWithoutAllReturnsEnvelopeSameMessage;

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

$newEnvelope = $envelope->withoutAll(TestStamp::class);
assertType('Envelope<\stdClass>', $newEnvelope);
