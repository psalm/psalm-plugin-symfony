<?php // An argument mode that has no translation is left unchanged

namespace PsalterFixtures\ArgumentUnknownMode;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;

final class MyCommand extends Command
{
  #[\Override]
  public function configure(): void
  {
    $this->addArgument('arg', InputArgument::REQUIRED | 4);
  }
}
