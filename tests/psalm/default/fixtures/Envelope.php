<?php // An envelope knows the class of its message and of its stamps

namespace Envelope;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\StampInterface;
use Symfony\Component\Messenger\Worker;

use function Psalm\Testing\assertType;

final class TestStamp implements StampInterface
{
    public function getDummy(): string
    {
        return 'dummy';
    }
}

$envelope = new Envelope(new \stdClass());

// The message
assertType('Envelope<\stdClass>', $envelope);
assertType('\stdClass', $envelope->getMessage());
assertType('Envelope<\stdClass>', Envelope::wrap($envelope));
assertType('Envelope<\stdClass>', $envelope->with());
assertType('Envelope<\stdClass>', $envelope->withoutAll(TestStamp::class));
assertType('Envelope<\stdClass>', $envelope->withoutStampsOfType(TestStamp::class));

/** @param Envelope<object> $envelope */
function acceptAnyMessage(Envelope $envelope): void
{
}

acceptAnyMessage($envelope);

// The stamps
$stamps = $envelope->all(TestStamp::class);
assertType('list<TestStamp>', $stamps);
foreach ($stamps as $stamp) {
    echo $stamp->getDummy();
}

foreach ($envelope->all() as $classStamps) {
    foreach ($classStamps as $stamp) {
        assertType('StampInterface', $stamp);
    }
}

$stamp = $envelope->last(TestStamp::class);
assertType('TestStamp|null', $stamp);
if ($stamp !== null) {
    echo $stamp->getDummy();
}

// Only the class of a stamp is accepted
// error: InvalidArgument "Argument 1 of Symfony\Component\Messenger\Envelope::all expects class-string<Symfony\Component\Messenger\Stamp\StampInterface>|null, but Symfony\Component\Messenger\Worker::class provided"
$envelope->all(Worker::class);
// error: InvalidArgument "Argument 1 of Symfony\Component\Messenger\Envelope::last expects class-string<Symfony\Component\Messenger\Stamp\StampInterface>, but Symfony\Component\Messenger\Worker::class provided"
$envelope->last(Worker::class);
// error: ArgumentTypeCoercion "Argument 1 of Symfony\Component\Messenger\Envelope::withoutAll expects class-string, but parent type 'type' provided"
// error: UndefinedClass "Class, interface or enum named type does not exist"
$envelope->withoutAll('type');
// error: ArgumentTypeCoercion "Argument 1 of Symfony\Component\Messenger\Envelope::withoutStampsOfType expects class-string, but parent type 'type' provided"
// error: UndefinedClass "Class, interface or enum named type does not exist"
$envelope->withoutStampsOfType('type');
