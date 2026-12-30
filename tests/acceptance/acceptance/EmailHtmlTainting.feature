@symfony-common
Feature: Email HTML tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Request;
      use Symfony\Component\Mime\Email;
      """

  Scenario: The client chooses the HTML body
    Given I have the following code
      """
      final class ContactController
      {
        public function __invoke(Request $request): void
        {
          (new Email())->html('<p>'.(string) $request->query->get('message').'</p>');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The client input is escaped before it joins the HTML body
    Given I have the following code
      """
      final class ContactController
      {
        public function __invoke(Request $request): void
        {
          (new Email())->html('<p>'.htmlspecialchars((string) $request->query->get('message')).'</p>');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The client chooses the text body
    Given I have the following code
      """
      final class ContactController
      {
        public function __invoke(Request $request): void
        {
          (new Email())->text((string) $request->query->get('message'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: An email keeps its fluent interface
    Given I have the following code
      """
      $email = (new Email())->subject('Hello')->html('<p>Hello</p>', 'utf-8')->text('Hello')->html(null);
      echo $email->getSubject() ?? '';
      """
    When I run Psalm
    Then I see no errors
