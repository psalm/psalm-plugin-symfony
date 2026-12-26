<?php // The arguments and options given to setDefinition() have the same types as the added ones

namespace Console\DefinitionGivesTypes;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class DefinitionArray extends Command
{
    #[\Override]
    protected function configure(): void
    {
        $this->setDefinition([
            new InputArgument('string', InputArgument::REQUIRED),
            new InputArgument('array', InputArgument::REQUIRED | InputArgument::IS_ARRAY),
            new InputOption('string', null, InputOption::VALUE_REQUIRED),
            new InputOption('array', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY),
            new InputOption('boolean', null, InputOption::VALUE_NONE),
        ]);
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        assertType('string', $input->getArgument('string'));
        assertType('array<int, string>', $input->getArgument('array'));
        assertType('null|string', $input->getOption('string'));
        assertType('array<int, string>', $input->getOption('array'));
        assertType('bool', $input->getOption('boolean'));

        return self::SUCCESS;
    }
}

final class DefinitionObject extends Command
{
    #[\Override]
    protected function configure(): void
    {
        $this->setDefinition(new InputDefinition([
            new InputArgument('string', InputArgument::REQUIRED),
            new InputArgument('array', InputArgument::REQUIRED | InputArgument::IS_ARRAY),
            new InputOption('string', null, InputOption::VALUE_REQUIRED),
            new InputOption('array', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY),
            new InputOption('boolean', null, InputOption::VALUE_NONE),
        ]));
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        assertType('string', $input->getArgument('string'));
        assertType('array<int, string>', $input->getArgument('array'));
        assertType('null|string', $input->getOption('string'));
        assertType('array<int, string>', $input->getOption('array'));
        assertType('bool', $input->getOption('boolean'));

        return self::SUCCESS;
    }
}
