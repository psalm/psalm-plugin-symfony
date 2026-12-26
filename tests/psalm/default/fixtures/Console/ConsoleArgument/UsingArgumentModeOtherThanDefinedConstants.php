<?php // Using argument mode other than defined constants raises issue

namespace Console\ConsoleArgument\UsingArgumentModeOtherThanDefinedConstants;

use Symfony\Component\Console\Command\Command;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        // error: InvalidConsoleArgumentValue "Use Symfony\Component\Console\Input\InputArgument constants"
        $this->addArgument('required_string', 1, 'String required argument');
    }
}
