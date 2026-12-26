<?php // Assert adding options with only named arguments works as expected

namespace Console\ConsoleOptionNamedArgs\AssertAddingOptionsNamedArgumentsWorks;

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
        $this->addOption(
            name: 'test',
            mode: InputOption::VALUE_REQUIRED,
            description: 'foo',
            shortcut: 't',
            default: 'test'
        );
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $string = $input->getOption('test');
        assertType('string', $string);

        return 0;
    }
}
