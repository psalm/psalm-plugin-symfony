<?php // Asserting options return types have inferred (without error), with a default value

namespace Console\ConsoleOption\OptionsReturnTypesHaveInferredWithoutErrorDefault;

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
        $this->addOption('option1', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, '', []);
        $this->addOption('option2', null, InputOption::VALUE_REQUIRED, '', 'default');
        $this->addOption('option3', null, InputOption::VALUE_NONE, '', true);
        $this->addOption('option4', null, InputOption::VALUE_OPTIONAL, '', false);
        $this->addOption('option5', null, InputOption::VALUE_OPTIONAL, '', null);
        $this->addOption('option6', null, InputOption::VALUE_OPTIONAL, '', 'default');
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

        $option4 = $input->getOption('option4');
        assertType('bool|null|string', $option4);

        $option5 = $input->getOption('option5');
        assertType('null|string', $option5);

        $option6 = $input->getOption('option6');
        assertType('null|string', $option6);

        return 0;
    }
}
