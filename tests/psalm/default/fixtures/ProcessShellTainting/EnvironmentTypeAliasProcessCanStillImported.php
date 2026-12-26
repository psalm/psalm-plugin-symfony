<?php // The environment type alias of a process can still be imported

namespace ProcessShellTainting\EnvironmentTypeAliasProcessCanStillImported;

use Symfony\Component\Process\Process;

/**
 * @psalm-import-type EnvArray from Process
 */
final class ArchiveRunner
{
    /** @param EnvArray $env */
    public function run(array $env): void
    {
        Process::fromShellCommandline('tar -czf backup.tgz uploads', null, $env)->mustRun();
    }
}
