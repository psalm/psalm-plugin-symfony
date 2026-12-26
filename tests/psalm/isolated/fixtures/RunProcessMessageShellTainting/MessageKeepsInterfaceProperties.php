<?php // A message keeps its interface and its properties

// psalm-tester: requires symfony/process >=7

namespace RunProcessMessageShellTainting\MessageKeepsInterfaceProperties;

use Symfony\Component\Process\Messenger\RunProcessMessage;

function describe(\Stringable $message, ?string $cwd): string
{
    return (string) $message.' in '.($cwd ?? '.');
}

$message = RunProcessMessage::fromShellCommandline('ls', '/tmp');
echo describe($message, $message->cwd);
