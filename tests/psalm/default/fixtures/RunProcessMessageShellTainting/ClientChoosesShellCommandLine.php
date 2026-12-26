<?php // The client chooses the shell command line

// psalm-tester: requires symfony/process >=7

namespace RunProcessMessageShellTainting\ClientChoosesShellCommandLine;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Messenger\RunProcessMessage;

final class ArchiveController
{
    public function __invoke(Request $request): void
    {
        // error: TaintedShell
        RunProcessMessage::fromShellCommandline('tar -czf backup.tgz '.(string) $request->query->get('directory'));
    }
}
