@symfony-common
Feature: PhpProcess eval tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Request;
      use Symfony\Component\Process\PhpProcess;
      use Symfony\Component\Process\Process;
      """

  Scenario: The client chooses the PHP script
    Given I have the following code
      """
      final class ScriptController
      {
        public function __invoke(Request $request): void
        {
          (new PhpProcess('<?php echo '.(string) $request->query->get('expression').';'))->mustRun();
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                                         |
      | TaintedEval | Detected tainted code passed to eval or similar |
    And I see no other errors

  Scenario: The PHP script is a literal
    Given I have the following code
      """
      final class ScriptController
      {
        public function __invoke(): void
        {
          (new PhpProcess('<?php echo PHP_VERSION;'))->mustRun();
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The client input reaches the PHP script only through an environment variable
    Given I have the following code
      """
      final class ScriptController
      {
        public function __invoke(Request $request): void
        {
          (new PhpProcess('<?php echo strlen(getenv("NAME"));'))->mustRun(null, ['NAME' => (string) $request->query->get('name')]);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A PHP process is still a process
    Given I have the following code
      """
      function run(Process $process): string
      {
        return $process->mustRun()->getOutput();
      }

      echo run(new PhpProcess('<?php echo PHP_VERSION;'));
      """
    When I run Psalm
    Then I see no errors
