<?php // Asserting options return types have inferred (without error)

namespace Console\ConsoleOption\OptionsReturnTypesHaveInferredWithoutError;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->addOption('required_array', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY);
        $this->addOption('required_string', null, InputOption::VALUE_REQUIRED);
        $this->addOption('boolean', null, InputOption::VALUE_NONE);
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $string = $input->getOption('required_string');
        $output->writeLn(sprintf('%s', $string ?? 'default'));

        $array = $input->getOption('required_array');
        foreach ($array as $value) {
            $output->writeLn(sprintf('%s', $value));
        };

        $this->boolean($input->getOption('boolean'));

        return 0;
    }

    private function boolean(bool $input): void
    {
    }
}
