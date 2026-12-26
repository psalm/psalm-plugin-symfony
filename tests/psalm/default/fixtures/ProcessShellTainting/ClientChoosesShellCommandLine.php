<?php // The client chooses the shell command line

namespace ProcessShellTainting\ClientChoosesShellCommandLine;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Process;

final class ArchiveController
{
    public function __invoke(Request $request): void
    {
        // error: TaintedShell
        Process::fromShellCommandline('tar -czf backup.tgz '.(string) $request->query->get('directory'))->mustRun();
    }
}
