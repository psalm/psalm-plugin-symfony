<?php // Wrapped envelope has the same message class

namespace Envelope\WrappedEnvelopeSameMessageClass;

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

$newEnvelope = Envelope::wrap($envelope);
assertType('Envelope<\stdClass>', $newEnvelope);
