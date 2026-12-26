<?php // Asserting arguments return types have inferred with const name

namespace Console\ConsoleArgument\ArgumentsReturnTypesHaveInferredConstName;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    const FOO_ARGUMENT_NAME = 'foo_argument_name';

    #[\Override]
    public function configure(): void
    {
        $this->addArgument(self::FOO_ARGUMENT_NAME, InputArgument::REQUIRED);
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $arg1 = $input->getArgument(self::FOO_ARGUMENT_NAME);
        assertType('string', $arg1);

        return 0;
    }
}
