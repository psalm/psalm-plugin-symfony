<?php // Input in the command line of a RunProcessMessage is reported, unless it is escaped

// psalm-tester: requires symfony/process >=7

namespace Taints\InputInCommandOfRunProcessMessageIsReported;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Messenger\RunProcessMessage;

function run(Request $request): void
{
    $input = (string) $request->query->get('input');

    RunProcessMessage::fromShellCommandline('tar -czf backup.tgz '.$input); // error: TaintedShell
    RunProcessMessage::fromShellCommandline('tar -czf backup.tgz '.escapeshellarg($input));
    RunProcessMessage::fromShellCommandline('tar -czf backup.tgz uploads');
    // Process escapes the items of an array
    new RunProcessMessage(['tar', '-czf', 'backup.tgz', $input]);
}
