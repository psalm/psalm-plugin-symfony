<?php // The shell command line is a literal

// psalm-tester: requires symfony/process >=7

namespace RunProcessMessageShellTainting\ShellCommandLineLiteral;

use Symfony\Component\Process\Messenger\RunProcessMessage;

final class ArchiveController
{
    public function __invoke(): void
    {
        RunProcessMessage::fromShellCommandline('tar -czf backup.tgz uploads');
    }
}
