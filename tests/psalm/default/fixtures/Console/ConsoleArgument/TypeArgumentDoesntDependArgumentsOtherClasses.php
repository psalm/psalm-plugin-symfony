<?php // The type of an argument doesn't depend on the arguments of the other classes

namespace Console\ConsoleArgument\TypeArgumentDoesntDependArgumentsOtherClasses;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->addArgument('format', InputArgument::REQUIRED);
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $own = $input->getArgument('format');
        assertType('string', $own);

        return 0;
    }
}

final class Helper
{
    public function help(InputInterface $input): void
    {
        // error: MixedAssignment "Unable to determine the type that $other is being assigned to"
        $other = $input->getArgument('format');
        assertType('mixed', $other);
    }
}
