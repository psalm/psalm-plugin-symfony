<?php // The type of an argument follows from its mode and its default

namespace Console\ArgumentHasTypeOfItsMode;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    private const NAME = 'name';

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addArgument('required', InputArgument::REQUIRED)
            ->addArgument('optional', InputArgument::OPTIONAL)
            ->addArgument('without_mode')
            ->addArgument('ternary', $this->isEnabled() ? InputArgument::REQUIRED : InputArgument::OPTIONAL)

            ->addArgument('required_array', InputArgument::REQUIRED | InputArgument::IS_ARRAY)
            ->addArgument('optional_array', InputArgument::IS_ARRAY | InputArgument::OPTIONAL)
            ->addArgument('array', InputArgument::IS_ARRAY)

            ->addArgument('default', InputArgument::OPTIONAL, '', 'default')
            ->addArgument('null_default', InputArgument::OPTIONAL, '', null)
            ->addArgument('required_null_default', InputArgument::REQUIRED, '', null)

            ->addArgument('suggestions', InputArgument::REQUIRED, '', null, ['pdf', 'csv'])
            ->addArgument('optional_suggestions', InputArgument::OPTIONAL, '', null, ['pdf', 'csv'])

            ->addArgument('named_default', default: 'default')
            ->addArgument(name: 'named', description: '', mode: InputArgument::OPTIONAL, default: 'default')
            ->addArgument(self::NAME, InputArgument::REQUIRED)
        ;
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        assertType('string', $input->getArgument('required'));
        assertType('null|string', $input->getArgument('optional'));
        assertType('null|string', $input->getArgument('without_mode'));
        assertType('null|string', $input->getArgument('ternary'));

        assertType('array<int, string>', $input->getArgument('required_array'));
        assertType('array<int, string>', $input->getArgument('optional_array'));
        assertType('array<int, string>', $input->getArgument('array'));

        assertType('string', $input->getArgument('default'));
        assertType('null|string', $input->getArgument('null_default'));
        assertType('string', $input->getArgument('required_null_default'));

        assertType('string', $input->getArgument('suggestions'));
        assertType('null|string', $input->getArgument('optional_suggestions'));

        assertType('string', $input->getArgument('named_default'));
        assertType('string', $input->getArgument('named'));
        assertType('string', $input->getArgument(self::NAME));

        return self::SUCCESS;
    }
}
