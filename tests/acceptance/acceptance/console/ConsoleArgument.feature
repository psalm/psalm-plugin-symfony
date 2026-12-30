@symfony-common
Feature: ConsoleArgument

  Background:
    Given I have issue handler "UnusedVariable,MissingClassConstType" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\Console\Command\Command;
      use Symfony\Component\Console\Input\InputArgument;
      use Symfony\Component\Console\Input\InputInterface;
      use Symfony\Component\Console\Output\OutputInterface;
      """

  Scenario: Using argument mode other than defined constants raises issue
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addArgument('required_string', 1, 'String required argument');
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                        | Message                                                     |
      | InvalidConsoleArgumentValue | Use Symfony\Component\Console\Input\InputArgument constants |
    And I see no other errors

  Scenario: Asserting arguments return types have inferred (without error)
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addArgument(
            'required_string',
            InputArgument::REQUIRED,
            'description',
            null,
            [
                'string1',
                'string2',
                'string3',
            ]
          );
          $this->addArgument('required_array', InputArgument::REQUIRED | InputArgument::IS_ARRAY);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $arg1 */
          $arg1 = $input->getArgument('required_string');

          /** @psalm-trace $arg2 */
          $arg2 = $input->getArgument('required_array');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message                   |
      | Trace | $arg1: string             |
      | Trace | $arg2: array<int, string> |
    And I see no other errors

  Scenario: Asserting arguments return types have inferred (without error) using Definition array
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->setDefinition([
            new InputArgument('required_string', InputArgument::REQUIRED),
            new InputArgument('required_array', InputArgument::REQUIRED | InputArgument::IS_ARRAY),
          ]);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $arg1 */
          $arg1 = $input->getArgument('required_string');

          /** @psalm-trace $arg2 */
          $arg2 = $input->getArgument('required_array');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message                   |
      | Trace | $arg1: string             |
      | Trace | $arg2: array<int, string> |
    And I see no other errors

  Scenario: Asserting arguments return types have inferred (without error) using Definition
    Given I have the following code
      """
      use Symfony\Component\Console\Input\InputDefinition;

      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->setDefinition(new InputDefinition([
            new InputArgument('required_string', InputArgument::REQUIRED),
            new InputArgument('required_array', InputArgument::REQUIRED | InputArgument::IS_ARRAY),
          ]));
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $arg1 */
          $arg1 = $input->getArgument('required_string');

          /** @psalm-trace $arg2 */
          $arg2 = $input->getArgument('required_array');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message                   |
      | Trace | $arg1: string             |
      | Trace | $arg2: array<int, string> |
    And I see no other errors

  Scenario: Asserting arguments return types have inferred with const name
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        const FOO_ARGUMENT_NAME = 'foo_argument_name';

        #[\Override]
        public function configure(): void
        {
          $this->addArgument(self::FOO_ARGUMENT_NAME, InputArgument::REQUIRED);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $arg1 */
          $arg1 = $input->getArgument(self::FOO_ARGUMENT_NAME);

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message             |
      | Trace | $arg1: string       |
    And I see no other errors

  Scenario: Asserting string arguments return types have inferred
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this
            ->addArgument('arg1', InputArgument::REQUIRED)
            ->addArgument('arg2')
            ->addArgument('arg3', InputArgument::OPTIONAL)
            ->addArgument('arg4', InputArgument::OPTIONAL)
            ->addArgument('arg5', InputArgument::OPTIONAL, '', 'default value')
            ->addArgument('arg6', InputArgument::OPTIONAL)
            ->addArgument('arg7', InputArgument::OPTIONAL, '', null)
            ->addArgument('arg8', InputArgument::REQUIRED, '', null)
          ;
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $arg1 */
          $arg1 = $input->getArgument('arg1');

          /** @psalm-trace $arg2 */
          $arg2 = $input->getArgument('arg2');

          /** @psalm-trace $arg3 */
          $arg3 = $input->getArgument('arg3');

          /** @psalm-trace $arg4 */
          $arg4 = $input->getArgument('arg4');

          /** @psalm-trace $arg5 */
          $arg5 = $input->getArgument('arg5');

          /** @psalm-trace $arg6 */
          $arg6 = $input->getArgument('arg6');

          /** @psalm-trace $arg7 */
          $arg7 = $input->getArgument('arg7');

          /** @psalm-trace $arg8 */
          $arg8 = $input->getArgument('arg8');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message             |
      | Trace | $arg1: string       |
      | Trace | $arg2: null\|string |
      | Trace | $arg3: null\|string |
      | Trace | $arg4: null\|string |
      | Trace | $arg5: string       |
      | Trace | $arg6: null\|string |
      | Trace | $arg7: null\|string |
      | Trace | $arg8: string       |
    And I see no other errors

  Scenario: Inferring argument types for a null mode
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addArgument('null_mode', null, 'description');
          $this->addArgument('null_mode_default', null, 'description', 'default value');
          $this->addArgument('omitted_mode');
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $nullMode */
          $nullMode = $input->getArgument('null_mode');

          /** @psalm-trace $nullModeDefault */
          $nullModeDefault = $input->getArgument('null_mode_default');

          /** @psalm-trace $omittedMode */
          $omittedMode = $input->getArgument('omitted_mode');

          return 0;
        }
      }

      final class DefinitionCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->setDefinition([new InputArgument('null_mode', null, 'description')]);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $definitionNullMode */
          $definitionNullMode = $input->getArgument('null_mode');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message                           |
      | Trace | $nullMode: null\|string           |
      | Trace | $nullModeDefault: string          |
      | Trace | $omittedMode: null\|string        |
      | Trace | $definitionNullMode: null\|string |
    And I see no other errors

  Scenario Outline: Asserting array arguments return types have inferred
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this
            <arg>
          ;
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $arg1 */
          $arg1 = $input->getArgument('arg1');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message                   |
      | Trace | $arg1: array<int, string> |
    And I see no other errors
    Examples:
      | arg                                                                       |
      | ->addArgument('arg1', InputArgument::IS_ARRAY)                            |
      | ->addArgument('arg1', InputArgument::IS_ARRAY \| InputArgument::REQUIRED) |
      | ->addArgument('arg1', InputArgument::IS_ARRAY \| InputArgument::OPTIONAL) |

  Scenario: Assert using ternary operator as argument mode does not raise false positive
    Given I have the following code
      """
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
          /** @psalm-trace $arg */
          $arg = $input->getArgument('arg');

          return 0;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message            |
      | Trace | $arg: null\|string |
    And I see no other errors

  Scenario: Use suggested values for argument
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addArgument(
            'format',
            InputArgument::OPTIONAL,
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

  Scenario: Psalter replaces an integer argument mode with the InputArgument constants
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addArgument('arg', 5);
        }
      }
      """
    When I run Psalter fixing "InvalidConsoleArgumentValue"
    Then I see the fixed code
      """
      $this->addArgument('arg', InputArgument::REQUIRED | InputArgument::IS_ARRAY);
      """

  Scenario: Psalter leaves an argument mode it cannot translate unchanged
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addArgument('arg', InputArgument::REQUIRED | 4);
        }
      }
      """
    When I run Psalter fixing "InvalidConsoleArgumentValue"
    Then I see the fixed code
      """
      $this->addArgument('arg', InputArgument::REQUIRED | 4);
      """

  Scenario: The type of an argument doesn't depend on the arguments of the other classes
    Given I have the following code
      """
      final class MyCommand extends Command
      {
        #[\Override]
        public function configure(): void
        {
          $this->addArgument('format', InputArgument::REQUIRED);
        }

        #[\Override]
        public function execute(InputInterface $input, OutputInterface $output): int
        {
          /** @psalm-trace $own */
          $own = $input->getArgument('format');

          return 0;
        }
      }

      final class Helper
      {
        public function help(InputInterface $input): void
        {
          /** @psalm-trace $other */
          $other = $input->getArgument('format');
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
