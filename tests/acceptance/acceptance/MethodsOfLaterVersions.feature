@symfony-6
Feature: Methods added in a later Symfony version

  Background:
    Given I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\File\UploadedFile;
      use Symfony\Component\Process\Messenger\RunProcessMessage;
      """

  Scenario: RunProcessMessage::fromShellCommandline() doesn't exist before Symfony 7.3
    Given I have the following code
      """
      RunProcessMessage::fromShellCommandline('ls');
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                           |
      | UndefinedMethod | Method Symfony\Component\Process\Messenger\RunProcessMessage::fromshellcommandline does not exist |
    And I see no other errors

  Scenario: UploadedFile::getClientOriginalPath() doesn't exist before Symfony 7.1
    Given I have the following code
      """
      function path(UploadedFile $file): void
      {
        $file->getClientOriginalPath();
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                         |
      | UndefinedMethod | Method Symfony\Component\HttpFoundation\File\UploadedFile::getClientOriginalPath does not exist |
    And I see no other errors
