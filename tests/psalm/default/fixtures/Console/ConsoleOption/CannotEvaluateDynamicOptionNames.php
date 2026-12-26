<?php // Cannot evaluate dynamic option names

namespace Console\ConsoleOption\CannotEvaluateDynamicOptionNames;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->addOption('foo');
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $optionName = 'foo';
        // error: MixedAssignment "Unable to determine the type that $option is being assigned to"
        $option = $input->getOption($optionName);
        assertType('mixed', $option);

        return 0;
    }
}
