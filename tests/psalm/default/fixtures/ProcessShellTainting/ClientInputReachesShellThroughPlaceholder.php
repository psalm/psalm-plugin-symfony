<?php // The client input reaches the shell only through a placeholder, which Process escapes

namespace ProcessShellTainting\ClientInputReachesShellThroughPlaceholder;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Process;

final class ArchiveController
{
    public function __invoke(Request $request): void
    {
        Process::fromShellCommandline('tar -czf backup.tgz "${:DIRECTORY}"')
          ->mustRun(null, ['DIRECTORY' => (string) $request->query->get('directory')]);
    }
}
