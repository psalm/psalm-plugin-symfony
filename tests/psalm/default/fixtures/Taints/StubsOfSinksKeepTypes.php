<?php // The stubs that make sinks of some methods leave the types of their classes as they are

namespace Taints\StubsOfSinksKeepTypes;

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Mailer\Transport\SendmailTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Process\PhpProcess;
use Symfony\Component\Process\Process;

/** @param \IteratorAggregate<string, string> $output */
function printOutput(\IteratorAggregate $output): void {}

function output(Process $process): string
{
    return $process->mustRun()->getOutput();
}

function describe(TransportInterface $transport): string
{
    return (string) $transport;
}

/** @psalm-import-type EnvArray from Process */
final class ArchiveRunner
{
    /** @param EnvArray $env */
    public function run(array $env): void
    {
        Process::fromShellCommandline('tar -czf backup.tgz uploads', null, $env)->mustRun();
    }
}

printOutput(Process::fromShellCommandline('ls'));
echo output(new PhpProcess('<?php echo PHP_VERSION;'));
echo describe(new SendmailTransport());

$dotenv = (new Dotenv('APP_ENV'))->usePutenv();
$dotenv->populate($dotenv->parse('NAME=value'));
