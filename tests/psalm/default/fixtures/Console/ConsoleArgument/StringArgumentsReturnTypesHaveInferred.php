<?php // Asserting string arguments return types have inferred

namespace Console\ConsoleArgument\StringArgumentsReturnTypesHaveInferred;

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
          ->addArgument('arg1', InputArgument::REQUIRED)
          ->addArgument('arg2')
          ->addArgument('arg3', InputArgument::OPTIONAL)
          ->addArgument('arg4', InputArgument::OPTIONAL)
          ->addArgument('arg5', InputArgument::OPTIONAL, '', 'default value')
          ->addArgument('arg6', InputArgument::OPTIONAL)
          ->addArgument('arg7', InputArgument::OPTIONAL, '', null)
          ->addArgument('arg8', InputArgument::REQUIRED, '', null)
        ;
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $arg1 = $input->getArgument('arg1');
        assertType('string', $arg1);

        $arg2 = $input->getArgument('arg2');
        assertType('null|string', $arg2);

        $arg3 = $input->getArgument('arg3');
        assertType('null|string', $arg3);

        $arg4 = $input->getArgument('arg4');
        assertType('null|string', $arg4);

        $arg5 = $input->getArgument('arg5');
        assertType('string', $arg5);

        $arg6 = $input->getArgument('arg6');
        assertType('null|string', $arg6);

        $arg7 = $input->getArgument('arg7');
        assertType('null|string', $arg7);

        $arg8 = $input->getArgument('arg8');
        assertType('string', $arg8);

        return 0;
    }
}
