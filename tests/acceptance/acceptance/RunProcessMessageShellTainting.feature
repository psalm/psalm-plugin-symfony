@symfony-7 @symfony-8
Feature: RunProcessMessage shell tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Request;
      use Symfony\Component\Process\Messenger\RunProcessMessage;
      """

  Scenario: The client chooses the shell command line
    Given I have the following code
      """
      final class ArchiveController
      {
        public function __invoke(Request $request): void
        {
          RunProcessMessage::fromShellCommandline('tar -czf backup.tgz '.(string) $request->query->get('directory'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type         | Message                     |
      | TaintedShell | Detected tainted shell code |
    And I see no other errors

  Scenario: The client input is escaped before it joins the shell command line
    Given I have the following code
      """
      final class ArchiveController
      {
        public function __invoke(Request $request): void
        {
          RunProcessMessage::fromShellCommandline('tar -czf backup.tgz '.escapeshellarg((string) $request->query->get('directory')));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The shell command line is a literal
    Given I have the following code
      """
      final class ArchiveController
      {
        public function __invoke(): void
        {
          RunProcessMessage::fromShellCommandline('tar -czf backup.tgz uploads');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The client input is an argument of the array form, which never reaches a shell unescaped
    Given I have the following code
      """
      final class ArchiveController
      {
        public function __invoke(Request $request): void
        {
          new RunProcessMessage(['tar', '-czf', 'backup.tgz', (string) $request->query->get('directory')]);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A message keeps its interface and its properties
    Given I have the following code
      """
      function describe(\Stringable $message, ?string $cwd): string
      {
        return (string) $message.' in '.($cwd ?? '.');
      }

      $message = RunProcessMessage::fromShellCommandline('ls', '/tmp');
      echo describe($message, $message->cwd);
      """
    When I run Psalm
    Then I see no errors
