<?php // The type of an option doesn't depend on the options of the other classes

namespace Console\ConsoleOption\TypeOptionDoesntDependOptionsOtherClasses;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->addOption('format', null, InputOption::VALUE_REQUIRED, '', 'txt');
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $own = $input->getOption('format');
        assertType('string', $own);

        return 0;
    }
}

final class Helper
{
    public function help(InputInterface $input): void
    {
        // error: MixedAssignment "Unable to determine the type that $other is being assigned to"
        $other = $input->getOption('format');
        assertType('mixed', $other);
    }
}
