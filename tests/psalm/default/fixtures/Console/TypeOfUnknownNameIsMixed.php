<?php // An argument or an option has a type only in the command that defines it, and not under a name that a variable holds

namespace Console\TypeOfUnknownNameIsMixed;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    #[\Override]
    protected function configure(): void
    {
        $this->addArgument('format', InputArgument::REQUIRED);
        $this->addOption('format', null, InputOption::VALUE_REQUIRED, '', 'txt');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        assertType('string', $input->getArgument('format'));
        assertType('string', $input->getOption('format'));

        // The name is in a variable
        $name = 'format';
        assertType('mixed', $input->getArgument($name));
        assertType('mixed', $input->getOption($name));

        return self::SUCCESS;
    }
}

// Another command can give the same name another type
final class Helper
{
    public function help(InputInterface $input): void
    {
        assertType('mixed', $input->getArgument('format'));
        assertType('mixed', $input->getOption('format'));
    }
}
