<?php // The shell command line is a literal

namespace ProcessShellTainting\ShellCommandLineLiteral;

use Symfony\Component\Process\Process;

final class ArchiveController
{
    public function __invoke(): void
    {
        Process::fromShellCommandline('tar -czf backup.tgz uploads')->mustRun();
    }
}
