<?php // The client input is escaped before it joins the shell command line

// psalm-tester: requires symfony/process >=7

namespace RunProcessMessageShellTainting\ClientInputEscapedBeforeJoinsShellCommandLine;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Messenger\RunProcessMessage;

final class ArchiveController
{
    public function __invoke(Request $request): void
    {
        RunProcessMessage::fromShellCommandline('tar -czf backup.tgz '.escapeshellarg((string) $request->query->get('directory')));
    }
}
