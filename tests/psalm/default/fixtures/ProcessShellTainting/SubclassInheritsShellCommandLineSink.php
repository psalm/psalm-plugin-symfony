<?php // A subclass inherits the shell command line sink

namespace ProcessShellTainting\SubclassInheritsShellCommandLineSink;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Process;

final class ArchiveProcess extends Process
{
}

final class ArchiveController
{
    public function __invoke(Request $request): void
    {
        // error: TaintedShell
        ArchiveProcess::fromShellCommandline('tar -czf backup.tgz '.(string) $request->query->get('directory'))->mustRun();
    }
}
