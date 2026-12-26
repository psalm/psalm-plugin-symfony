<?php // Asserting options return types have inferred (with errors)

namespace Console\ConsoleOption\OptionsReturnTypesHaveInferredErrors;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->addOption('optional_string2', null, InputOption::VALUE_OPTIONAL);
        $this->addOption('required_string3', null, InputOption::VALUE_REQUIRED);
        $this->addOption('optional_array', null, InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY);
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $string2 = $input->getOption('optional_string2');
        // error: PossiblyNullArgument "Argument 2 of sprintf cannot be null, possibly null value provided"
        $output->writeLn(sprintf('%s', $string2));

        $string3 = $input->getOption('required_string3');
        // error: PossiblyNullArgument "Argument 2 of sprintf cannot be null, possibly null value provided"
        $output->writeLn(sprintf('%s', $string3));

        $array = $input->getOption('optional_array');
        foreach ($array as $value) {
            // error: PossiblyNullArgument "Argument 2 of sprintf cannot be null, possibly null value provided"
            $output->writeLn(sprintf('%s', $value));
        };

        return 0;
    }
}
