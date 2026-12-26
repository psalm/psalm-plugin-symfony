<?php // Inferring option types for null and negatable modes

namespace Console\ConsoleOption\InferringOptionTypesNullNegatableModes;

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
        $this->addOption('negatable', null, InputOption::VALUE_NEGATABLE);
        $this->addOption('negatable_default', null, InputOption::VALUE_NEGATABLE, '', false);
        $this->addOption('null_mode', null, null);
        $this->addOption('omitted_mode');
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $negatable = $input->getOption('negatable');
        assertType('bool|null', $negatable);
        $negatableDefault = $input->getOption('negatable_default');
        assertType('bool', $negatableDefault);
        $nullMode = $input->getOption('null_mode');
        assertType('bool', $nullMode);
        $omittedMode = $input->getOption('omitted_mode');
        assertType('bool', $omittedMode);
        return 0;
    }
}
