<?php // Asserting options return types have inferred with -- prefix in names

namespace Console\ConsoleOption\OptionsReturnTypesHaveInferredPrefixNames;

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
        $this->addOption('--option1', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, '', []);
        $this->addOption('--option2', null, InputOption::VALUE_REQUIRED, '', 'default');
        $this->addOption('--option3', null, InputOption::VALUE_NONE, '', true);
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $option1 = $input->getOption('option1');
        assertType('array<int, string>', $option1);

        $option2 = $input->getOption('option2');
        assertType('string', $option2);

        $option3 = $input->getOption('option3');
        assertType('bool', $option3);

        return 0;
    }
}
