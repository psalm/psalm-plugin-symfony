<?php // A mode with a constant Psalm doesn't load, like InputOption::HIDDEN of a newer symfony/console

namespace Console\ConsoleOption\ModeConstantDoesntLoadLikeInputOptionHIDDEN;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class Flags
{
    public const HIDDEN = 1 << 6;
}

final class MyCommand extends Command
{
    #[\Override]
    public function configure(): void
    {
        $this->addOption('flag', null, InputOption::VALUE_NONE | Flags::HIDDEN);
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->boolean($input->getOption('flag'));

        return 0;
    }

    private function boolean(bool $input): void
    {
    }
}
