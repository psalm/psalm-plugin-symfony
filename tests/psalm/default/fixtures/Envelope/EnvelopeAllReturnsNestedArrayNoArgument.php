<?php // Envelope::all() returns a nested array when no argument is provided

namespace Envelope\EnvelopeAllReturnsNestedArrayNoArgument;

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

$stamps = $envelope->all();
foreach ($stamps as $className => $classStamps) {
    foreach ($classStamps as $stamp) {
        assertType('StampInterface', $stamp);
    }
}
