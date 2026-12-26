<?php // An integer option mode is replaced with the InputOption constants

namespace PsalterFixtures\OptionIntegerMode;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;

final class MyCommand extends Command
{
  #[\Override]
  public function configure(): void
  {
    $this->addOption('opt', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY);
  }
}
