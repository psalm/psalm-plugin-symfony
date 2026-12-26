<?php // Use suggested values for argument

namespace Console\ConsoleArgument\UseSuggestedValuesArgument;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->addArgument(
            'format',
            InputArgument::OPTIONAL,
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
