<?php // Envelope::all() returns a list with objects of the provided class name

namespace Envelope\EnvelopeAllReturnsListObjectsProvidedClass;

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

$stamps = $envelope->all(TestStamp::class);
assertType('list<TestStamp>', $stamps);
foreach ($stamps as $stamp) {
    $dummy = $stamp->getDummy();
}
