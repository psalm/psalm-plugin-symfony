<?php // The client input is escaped before it joins the shell command line

namespace ProcessShellTainting\ClientInputEscapedBeforeJoinsShellCommandLine;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Process;

final class ArchiveController
{
    public function __invoke(Request $request): void
    {
        Process::fromShellCommandline('tar -czf backup.tgz '.escapeshellarg((string) $request->query->get('directory')))->mustRun();
    }
}
