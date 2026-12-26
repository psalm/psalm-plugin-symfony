<?php // Envelope is aware of the message class

namespace Envelope\EnvelopeAwareMessageClass;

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

assertType('Envelope<\stdClass>', $envelope);
