<?php // Envelope::last() returns a nullable object of the provided class name

namespace Envelope\EnvelopeLastReturnsNullableObjectProvided;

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

$stamp = $envelope->last(TestStamp::class);
assertType('TestStamp|null', $stamp);
if ($stamp !== null) {
    $dummy = $stamp->getDummy();
}
