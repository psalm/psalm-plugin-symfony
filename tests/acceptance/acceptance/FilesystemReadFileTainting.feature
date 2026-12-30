@symfony-7 @symfony-8
Feature: Filesystem::readFile() tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\Filesystem\Filesystem;
      use Symfony\Component\HttpFoundation\Request;
      """

  Scenario: The client chooses the file to read
    Given I have the following code
      """
      final class ReportController
      {
        public function __invoke(Request $request): void
        {
          (new Filesystem())->readFile('/var/reports/'.(string) $request->query->get('name'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                        |
      | TaintedFile | Detected tainted file handling |
    And I see no other errors

  Scenario: The path of the file is a literal
    Given I have the following code
      """
      echo strlen((new Filesystem())->readFile('/var/reports/latest'));
      """
    When I run Psalm
    Then I see no errors
