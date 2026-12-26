<?php // A PHP process is still a process

namespace PhpProcessEvalTainting\PHPProcessStillProcess;

use Symfony\Component\Process\PhpProcess;
use Symfony\Component\Process\Process;

function run(Process $process): string
{
    return $process->mustRun()->getOutput();
}

echo run(new PhpProcess('<?php echo PHP_VERSION;'));
