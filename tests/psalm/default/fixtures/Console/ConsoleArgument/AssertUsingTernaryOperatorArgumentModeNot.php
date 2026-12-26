<?php // Assert using ternary operator as argument mode does not raise false positive

namespace Console\ConsoleArgument\AssertUsingTernaryOperatorArgumentModeNot;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    private bool $foo;

    public function __construct(bool $foo)
    {
        $this->foo = $foo;
    }

    #[\Override]
    public function configure(): void
    {
        $this->addArgument('arg', $this->foo ? InputArgument::REQUIRED : InputArgument::OPTIONAL);
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $arg = $input->getArgument('arg');
        assertType('null|string', $arg);

        return 0;
    }
}
