<?php // Using option mode other than defined constants raises issue

namespace Console\ConsoleOption\UsingOptionModeOtherThanDefinedConstants;

use Symfony\Component\Console\Command\Command;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        // error: InvalidConsoleOptionValue "Use Symfony\Component\Console\Input\InputOption constants"
        $this->addOption('option', null, 1);
    }
}
