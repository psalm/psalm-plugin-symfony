<?php // The client input is an argument of the array form, which never reaches a shell unescaped

// psalm-tester: requires symfony/process >=7

namespace RunProcessMessageShellTainting\ClientInputArgumentArrayFormNeverReachesShell;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\Messenger\RunProcessMessage;

final class ArchiveController
{
    public function __invoke(Request $request): void
    {
        new RunProcessMessage(['tar', '-czf', 'backup.tgz', (string) $request->query->get('directory')]);
    }
}
