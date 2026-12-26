<?php // The client input is an argument of the array form, which never reaches a shell unescaped

namespace ProcessShellTainting\ClientInputArgumentArrayFormNeverReachesShell;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Process;

final class ArchiveController
{
    public function __invoke(Request $request): void
    {
        (new Process(['tar', '-czf', 'backup.tgz', (string) $request->query->get('directory')]))->mustRun();
    }
}
