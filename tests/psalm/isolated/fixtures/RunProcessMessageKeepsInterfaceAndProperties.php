<?php // The command line that a message of the process component is created from does not hide its interface and its properties

// psalm-tester: requires symfony/process >=7

namespace RunProcessMessageKeepsInterfaceAndProperties;

use Symfony\Component\Process\Messenger\RunProcessMessage;

// Not beside other fixtures: the cast would give the taints of every Stringable class
function describe(\Stringable $message, ?string $cwd): string
{
    return (string) $message.' in '.($cwd ?? '.');
}

$message = RunProcessMessage::fromShellCommandline('ls', '/tmp');
echo describe($message, $message->cwd);
