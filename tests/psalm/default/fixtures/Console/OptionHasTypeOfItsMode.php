<?php // The type of an option follows from its mode and its default

namespace Console\OptionHasTypeOfItsMode;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

use function Psalm\Testing\assertType;

final class MyCommand extends Command
{
    // Like InputOption::HIDDEN, which the symfony/console that runs with Psalm may not have
    private const HIDDEN = 1 << 6;

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption('without_mode')
            ->addOption('null_mode', null, null)
            ->addOption('none', null, InputOption::VALUE_NONE)
            ->addOption('none_default', null, InputOption::VALUE_NONE, '', true)
            ->addOption('none_hidden', null, InputOption::VALUE_NONE | self::HIDDEN)
            ->addOption('negatable', null, InputOption::VALUE_NEGATABLE)
            ->addOption('negatable_default', null, InputOption::VALUE_NEGATABLE, '', false)

            ->addOption('required', null, InputOption::VALUE_REQUIRED)
            ->addOption('required_default', null, InputOption::VALUE_REQUIRED, '', 'default')

            ->addOption('optional', null, InputOption::VALUE_OPTIONAL)
            ->addOption('optional_default', null, InputOption::VALUE_OPTIONAL, '', 'default')
            ->addOption('optional_null_default', null, InputOption::VALUE_OPTIONAL, '', null)
            ->addOption('optional_false_default', null, InputOption::VALUE_OPTIONAL, '', false)

            ->addOption('required_array', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY)
            ->addOption('required_array_default', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, '', [])
            ->addOption('optional_array', null, InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY)

            ->addOption('suggestions', null, InputOption::VALUE_OPTIONAL, '', null, ['pdf', 'csv'])

            ->addOption('named_default', mode: InputOption::VALUE_REQUIRED, default: 'default')
            ->addOption(name: 'named', mode: InputOption::VALUE_REQUIRED, description: '', shortcut: 'n', default: 'default')
            ->addOption('--dashes', null, InputOption::VALUE_REQUIRED, '', 'default')
        ;
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        assertType('bool', $input->getOption('without_mode'));
        assertType('bool', $input->getOption('null_mode'));
        assertType('bool', $input->getOption('none'));
        assertType('bool', $input->getOption('none_default'));
        assertType('bool', $input->getOption('none_hidden'));
        assertType('bool|null', $input->getOption('negatable'));
        assertType('bool', $input->getOption('negatable_default'));

        // An option that is not given is null, unless it has a default
        assertType('null|string', $input->getOption('required'));
        assertType('string', $input->getOption('required_default'));

        // An option given without a value is null, whatever its default
        assertType('null|string', $input->getOption('optional'));
        assertType('null|string', $input->getOption('optional_default'));
        assertType('null|string', $input->getOption('optional_null_default'));
        assertType('bool|null|string', $input->getOption('optional_false_default'));

        assertType('array<int, string>', $input->getOption('required_array'));
        assertType('array<int, string>', $input->getOption('required_array_default'));
        assertType('array<int, null|string>', $input->getOption('optional_array'));

        assertType('null|string', $input->getOption('suggestions'));

        assertType('string', $input->getOption('named_default'));
        assertType('string', $input->getOption('named'));
        assertType('string', $input->getOption('dashes'));

        return self::SUCCESS;
    }
}
