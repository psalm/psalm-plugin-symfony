<?php // Envelope::last() expects a class name implementing StampInterface

namespace Envelope\EnvelopeLastExpectsClassNameImplementing;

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

// error: InvalidArgument "Argument 1 of Symfony\Component\Messenger\Envelope::last expects class-string<Symfony\Component\Messenger\Stamp\StampInterface>, but Symfony\Component\Messenger\Worker::class provided"
$stamp = $envelope->last(\Symfony\Component\Messenger\Worker::class);
