@symfony-common
Feature: Dotenv shell tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Request;
      use Symfony\Component\Dotenv\Dotenv;
      """

  Scenario: The client chooses the content of the .env file, whose commands run in a shell
    Given I have the following code
      """
      final class EnvController
      {
        public function __invoke(Request $request): void
        {
          (new Dotenv())->parse((string) $request->query->get('env'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type         | Message                     |
      | TaintedShell | Detected tainted shell code |
    And I see no other errors

  Scenario: The client input is escaped before it joins the content of the .env file
    Given I have the following code
      """
      final class EnvController
      {
        public function __invoke(Request $request): void
        {
          (new Dotenv())->parse('NAME='.escapeshellarg((string) $request->query->get('name')));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The content of the .env file is a literal
    Given I have the following code
      """
      final class EnvController
      {
        public function __invoke(): void
        {
          (new Dotenv())->parse('NAME=$(hostname)');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The other methods of Dotenv keep their types
    Given I have the following code
      """
      $dotenv = (new Dotenv('APP_ENV'))->usePutenv();
      $dotenv->populate($dotenv->parse('NAME=value'));
      """
    When I run Psalm
    Then I see no errors
