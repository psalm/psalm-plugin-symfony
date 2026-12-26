<?php // Asserting array arguments return types have inferred | ->addArgument('arg1', InputArgument::IS_ARRAY | InputArgument::REQUIRED)

namespace Console\ConsoleArgument\ArrayArgumentsReturnTypesHaveInferred\AddArgumentArg1InputArgumentARRAY;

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
        $this
          ->addArgument('arg1', InputArgument::IS_ARRAY | InputArgument::REQUIRED)
        ;
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $arg1 = $input->getArgument('arg1');
        assertType('array<int, string>', $arg1);

        return 0;
    }
}
