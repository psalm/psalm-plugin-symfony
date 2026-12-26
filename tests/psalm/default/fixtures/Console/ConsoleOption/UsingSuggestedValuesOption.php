<?php // Using suggested values for option

namespace Console\ConsoleOption\UsingSuggestedValuesOption;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->addOption(
            'format',
            null,
            InputOption::VALUE_OPTIONAL,
            'The format to use',
            null,
            [
                'pdf',
                'excel',
                'csv',
            ],
        );
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        return self::SUCCESS;
    }
}
