<?php // A mode has to be a constant and not its value

namespace Console\IntegerModeIsReported;

use Symfony\Component\Console\Command\Command;

final class MyCommand extends Command
{
    #[\Override]
    protected function configure(): void
    {
        // error: InvalidConsoleArgumentValue "Use Symfony\Component\Console\Input\InputArgument constants"
        $this->addArgument('argument', 1);
        // error: InvalidConsoleOptionValue "Use Symfony\Component\Console\Input\InputOption constants"
        $this->addOption('option', null, 1);
    }
}
