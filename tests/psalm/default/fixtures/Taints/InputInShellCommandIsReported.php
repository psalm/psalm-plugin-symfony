<?php // Input in a command that a shell runs is reported, unless it is escaped

namespace Taints\InputInShellCommandIsReported;

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Transport\SendmailTransport;
use Symfony\Component\Process\Process;

final class ArchiveProcess extends Process {}

function run(Request $request): void
{
    $input = (string) $request->query->get('input');
    $escaped = escapeshellarg($input);

    // The command line of a process
    Process::fromShellCommandline('tar -czf backup.tgz '.$input)->mustRun(); // error: TaintedShell
    ArchiveProcess::fromShellCommandline('tar -czf backup.tgz '.$input)->mustRun(); // error: TaintedShell
    Process::fromShellCommandline('tar -czf backup.tgz '.$escaped)->mustRun();
    Process::fromShellCommandline('tar -czf backup.tgz uploads')->mustRun();
    // Process escapes the values of placeholders, and the items of an array
    Process::fromShellCommandline('tar -czf backup.tgz "${:DIRECTORY}"')->mustRun(null, ['DIRECTORY' => $input]);
    (new Process(['tar', '-czf', 'backup.tgz', $input]))->mustRun();

    // The command that sends an email
    new SendmailTransport('/usr/sbin/sendmail -t -f'.$input); // error: TaintedShell
    new SendmailTransport('/usr/sbin/sendmail -t -f'.$escaped);
    new SendmailTransport('/usr/sbin/sendmail -t');

    // The content of an .env file, where $(...) is a command
    (new Dotenv())->parse($input); // error: TaintedShell
    (new Dotenv())->parse('NAME='.$escaped);
    (new Dotenv())->parse('NAME=$(hostname)');
}
