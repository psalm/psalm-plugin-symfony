<?php // An integer argument mode is replaced with the InputArgument constants

namespace PsalterFixtures\ArgumentIntegerMode;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;

final class MyCommand extends Command
{
  #[\Override]
  public function configure(): void
  {
    $this->addArgument('arg', InputArgument::REQUIRED | InputArgument::IS_ARRAY);
  }
}
