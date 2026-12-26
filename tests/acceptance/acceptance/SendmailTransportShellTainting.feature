@symfony-common
Feature: SendmailTransport shell tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Request;
      use Symfony\Component\Mailer\Transport\SendmailTransport;
      use Symfony\Component\Mailer\Transport\TransportInterface;
      """

  Scenario: The client chooses the sendmail command
    Given I have the following code
      """
      final class MailController
      {
        public function __invoke(Request $request): void
        {
          new SendmailTransport('/usr/sbin/sendmail -t -f'.(string) $request->query->get('sender'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type         | Message                     |
      | TaintedShell | Detected tainted shell code |
    And I see no other errors

  Scenario: The client input is escaped before it joins the sendmail command
    Given I have the following code
      """
      final class MailController
      {
        public function __invoke(Request $request): void
        {
          new SendmailTransport('/usr/sbin/sendmail -t -f'.escapeshellarg((string) $request->query->get('sender')));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The sendmail command is a literal
    Given I have the following code
      """
      final class MailController
      {
        public function __invoke(): void
        {
          new SendmailTransport('/usr/sbin/sendmail -t');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A sendmail transport is still a transport
    Given I have the following code
      """
      function describe(TransportInterface $transport): string
      {
        return (string) $transport;
      }

      echo describe(new SendmailTransport());
      """
    When I run Psalm
    Then I see no errors
