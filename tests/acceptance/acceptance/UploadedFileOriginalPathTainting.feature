@symfony-7 @symfony-8
Feature: UploadedFile original path tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\File\UploadedFile;
      """

  Scenario Outline: What the client says about an uploaded file is used as a path
    Given I have the following code
      """
      final class UploadController
      {
        public function __invoke(UploadedFile $file): void
        {
          unlink('/var/uploads/' . $file-><method>());
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                        |
      | TaintedFile | Detected tainted file handling |
    And I see no other errors
    Examples:
      | method                |
      | getClientOriginalName |
      | getClientOriginalPath |
