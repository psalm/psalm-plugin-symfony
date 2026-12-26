<?php // Envelope::all() expects a class name implementing StampInterface

namespace Envelope\EnvelopeAllExpectsClassNameImplementing;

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

// error: InvalidArgument "Argument 1 of Symfony\Component\Messenger\Envelope::all expects class-string<Symfony\Component\Messenger\Stamp\StampInterface>|null, but Symfony\Component\Messenger\Worker::class provided"
$stamps = $envelope->all(\Symfony\Component\Messenger\Worker::class);
