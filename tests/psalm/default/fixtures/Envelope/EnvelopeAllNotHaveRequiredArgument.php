<?php // Envelope::all() does not have a required argument

namespace Envelope\EnvelopeAllNotHaveRequiredArgument;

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

$stamps = $envelope->all();
