<?php // Envelope::withoutAll accepts only a FQCN

namespace Envelope\EnvelopeWithoutAllAcceptsFQCN;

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

// error: ArgumentTypeCoercion "Argument 1 of Symfony\Component\Messenger\Envelope::withoutAll expects class-string, but parent type 'type' provided"
// error: UndefinedClass "Class, interface or enum named type does not exist"
$newEnvelope = $envelope->withoutAll('type');
