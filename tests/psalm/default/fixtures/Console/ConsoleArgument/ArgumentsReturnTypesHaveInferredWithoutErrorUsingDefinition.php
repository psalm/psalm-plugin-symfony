<?php // Asserting arguments return types have inferred (without error) using Definition

namespace Console\ConsoleArgument\ArgumentsReturnTypesHaveInferredWithoutErrorUsingDefinition;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Input\InputDefinition;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->setDefinition(new InputDefinition([
            new InputArgument('required_string', InputArgument::REQUIRED),
            new InputArgument('required_array', InputArgument::REQUIRED | InputArgument::IS_ARRAY),
        ]));
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $arg1 = $input->getArgument('required_string');
        assertType('string', $arg1);

        $arg2 = $input->getArgument('required_array');
        assertType('array<int, string>', $arg2);

        return 0;
    }
}
