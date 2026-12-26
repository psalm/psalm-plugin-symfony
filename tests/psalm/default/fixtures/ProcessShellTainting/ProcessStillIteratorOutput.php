<?php // A process is still an iterator of its output

namespace ProcessShellTainting\ProcessStillIteratorOutput;

use Symfony\Component\Process\Process;

/** @param \IteratorAggregate<string, string> $output */
function printOutput(\IteratorAggregate $output): void
{
}

printOutput(Process::fromShellCommandline('ls'));
