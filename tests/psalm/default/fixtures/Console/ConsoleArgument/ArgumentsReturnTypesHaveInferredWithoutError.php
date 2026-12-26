<?php // Asserting arguments return types have inferred (without error)

namespace Console\ConsoleArgument\ArgumentsReturnTypesHaveInferredWithoutError;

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
        $this->addArgument(
            'required_string',
            InputArgument::REQUIRED,
            'description',
            null,
            [
                'string1',
                'string2',
                'string3',
            ]
        );
        $this->addArgument('required_array', InputArgument::REQUIRED | InputArgument::IS_ARRAY);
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
