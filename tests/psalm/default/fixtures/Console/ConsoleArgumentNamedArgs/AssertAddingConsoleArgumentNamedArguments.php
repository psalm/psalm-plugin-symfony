<?php // Assert adding console argument with only named arguments works as expected

namespace Console\ConsoleArgumentNamedArgs\AssertAddingConsoleArgumentNamedArguments;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    #[\Override]
    protected function configure(): void
    {
        $this->addArgument(name: 'test', description: 'foo', mode: InputArgument::OPTIONAL, default: 'test');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $argument = $input->getArgument('test');
        assertType('string', $argument);

        return 0;
    }
}
