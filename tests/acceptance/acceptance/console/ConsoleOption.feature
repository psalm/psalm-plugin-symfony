@symfony-common
Feature: ConsoleOption

  Background:
    Given I have issue handlers "UnusedParam,UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\Console\Command\Command;
      use Symfony\Component\Console\Input\InputOption;
      use Symfony\Component\Console\Input\InputInterface;
      use Symfony\Component\Console\Output\OutputInterface;
      """

  Scenario: Using option mode other than defined constants raises issue
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption('option', null, 1);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                        | Message                                                     |
      | InvalidConsoleOptionValue   | Use Symfony\Component\Console\Input\InputOption constants   |
    And I see no other errors

  Scenario: Inferring option types for null and negatable modes
    Given I have the following code
      """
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
          /** @psalm-trace $negatable */
          $negatable = $input->getOption('negatable');
          /** @psalm-trace $negatableDefault */
          $negatableDefault = $input->getOption('negatable_default');
          /** @psalm-trace $nullMode */
          $nullMode = $input->getOption('null_mode');
          /** @psalm-trace $omittedMode */
          $omittedMode = $input->getOption('omitted_mode');
          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message                   |
      | Trace | $negatable: bool\|null    |
      | Trace | $negatableDefault: bool   |
      | Trace | $nullMode: bool           |
      | Trace | $omittedMode: bool        |
    And I see no other errors

  Scenario: Asserting options return types have inferred (without error)
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption('required_array', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY);
          $this->addOption('required_string', null, InputOption::VALUE_REQUIRED);
          $this->addOption('boolean', null, InputOption::VALUE_NONE);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          $string = $input->getOption('required_string');
          $output->writeLn(sprintf('%s', $string ?? 'default'));

          $array = $input->getOption('required_array');
          foreach ($array as $value) {
            $output->writeLn(sprintf('%s', $value));
          };

          $this->boolean($input->getOption('boolean'));

          return 0;
        }

        private function boolean(bool $input): void
        {
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A mode with a constant Psalm doesn't load, like InputOption::HIDDEN of a newer symfony/console
    Given I have the following code
      """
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
      """
    When I run Psalm
    Then I see no errors

  Scenario: Asserting options return types have inferred (without error), with a default value
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption('option1', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, '', []);
          $this->addOption('option2', null, InputOption::VALUE_REQUIRED, '', 'default');
          $this->addOption('option3', null, InputOption::VALUE_NONE, '', true);
          $this->addOption('option4', null, InputOption::VALUE_OPTIONAL, '', false);
          $this->addOption('option5', null, InputOption::VALUE_OPTIONAL, '', null);
          $this->addOption('option6', null, InputOption::VALUE_OPTIONAL, '', 'default');
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $option1 */
          $option1 = $input->getOption('option1');

          /** @psalm-trace $option2 */
          $option2 = $input->getOption('option2');

          /** @psalm-trace $option3 */
          $option3 = $input->getOption('option3');

          /** @psalm-trace $option4 */
          $option4 = $input->getOption('option4');

          /** @psalm-trace $option5 */
          $option5 = $input->getOption('option5');

          /** @psalm-trace $option6 */
          $option6 = $input->getOption('option6');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message                      |
      | Trace | $option1: array<int, string> |
      | Trace | $option2: string             |
      | Trace | $option3: bool               |
      | Trace | $option4: bool               |
      | Trace | $option5: null\|string       |
      | Trace | $option6: null\|string       |
    And I see no other errors

  Scenario: Asserting options return types have inferred with -- prefix in names
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption('--option1', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, '', []);
          $this->addOption('--option2', null, InputOption::VALUE_REQUIRED, '', 'default');
          $this->addOption('--option3', null, InputOption::VALUE_NONE, '', true);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $option1 */
          $option1 = $input->getOption('option1');

          /** @psalm-trace $option2 */
          $option2 = $input->getOption('option2');

          /** @psalm-trace $option3 */
          $option3 = $input->getOption('option3');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message                      |
      | Trace | $option1: array<int, string> |
      | Trace | $option2: string             |
      | Trace | $option3: bool               |
    And I see no other errors

  Scenario: Asserting options return types have inferred (without error) using Definition
    Given I have the following code
      """
      use Symfony\Component\Console\Input\InputDefinition;

      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->setDefinition(new InputDefinition([
            new InputOption('required_array', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY),
            new InputOption('required_string', null, InputOption::VALUE_REQUIRED),
            new InputOption('boolean', null, InputOption::VALUE_NONE),
          ]));
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          $string = $input->getOption('required_string');
          $output->writeLn(sprintf('%s', $string ?? 'default'));

          $array = $input->getOption('required_array');
          foreach ($array as $value) {
            $output->writeLn(sprintf('%s', $value));
          };

          $this->boolean($input->getOption('boolean'));

          return 0;
        }

        private function boolean(bool $input): void
        {
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Asserting options return types have inferred (without error) using Definition array
    Given I have the following code
      """
      use Symfony\Component\Console\Input\InputDefinition;

      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->setDefinition([
            new InputOption('required_array', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY),
            new InputOption('required_string', null, InputOption::VALUE_REQUIRED),
            new InputOption('boolean', null, InputOption::VALUE_NONE),
          ]);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          $string = $input->getOption('required_string');
          $output->writeLn(sprintf('%s', $string ?? 'default'));

          $array = $input->getOption('required_array');
          foreach ($array as $value) {
            $output->writeLn(sprintf('%s', $value));
          };

          $this->boolean($input->getOption('boolean'));

          return 0;
        }

        private function boolean(bool $input): void
        {
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Asserting options return types have inferred (with errors)
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption('optional_string2', null, InputOption::VALUE_OPTIONAL);
          $this->addOption('required_string3', null, InputOption::VALUE_REQUIRED);
          $this->addOption('optional_array', null, InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          $string2 = $input->getOption('optional_string2');
          $output->writeLn(sprintf('%s', $string2));

          $string3 = $input->getOption('required_string3');
          $output->writeLn(sprintf('%s', $string3));

          $array = $input->getOption('optional_array');
          foreach ($array as $value) {
            $output->writeLn(sprintf('%s', $value));
          };

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                 | Message                                                            |
      | PossiblyNullArgument | Argument 2 of sprintf cannot be null, possibly null value provided |
      | PossiblyNullArgument | Argument 2 of sprintf cannot be null, possibly null value provided |
      | PossiblyNullArgument | Argument 2 of sprintf cannot be null, possibly null value provided |
    And I see no other errors

  Scenario: Cannot evaluate dynamic option names
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption('foo');
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          $optionName = 'foo';
          /** @psalm-trace $option */
          $option = $input->getOption($optionName);

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                        |
      | MixedAssignment | Unable to determine the type that $option is being assigned to |
      | Trace           | $option: mixed                                                 |
    And I see no other errors

  Scenario: Using suggested values for option
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption(
            'format',
            null,
            InputOption::VALUE_OPTIONAL,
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
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter replaces an integer option mode with the InputOption constants
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption('opt', null, 10);
        }
      }
      """
    When I run Psalter fixing "InvalidConsoleOptionValue"
    Then I see the fixed code
      """
      $this->addOption('opt', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY);
      """

  Scenario: The type of an option doesn't depend on the options of the other classes
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addOption('format', null, InputOption::VALUE_REQUIRED, '', 'txt');
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $own */
          $own = $input->getOption('format');

          return 0;
        }
      }

      final class Helper
      {
        public function help(InputInterface $input): void
        {
          /** @psalm-trace $other */
          $other = $input->getOption('format');
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                       |
      | Trace           | $own: string                                                  |
      | MixedAssignment | Unable to determine the type that $other is being assigned to |
      | Trace           | $other: mixed                                                 |
    And I see no other errors
