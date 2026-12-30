@symfony-common
Feature: ExpressionLanguage eval tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
      use Symfony\Component\HttpFoundation\Request;
      """

  Scenario: The client chooses the expression to evaluate
    Given I have the following code
      """
      final class RuleController
      {
        public function __invoke(Request $request): void
        {
          (new ExpressionLanguage())->evaluate((string) $request->query->get('rule'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                                         |
      | TaintedEval | Detected tainted code passed to eval or similar |
    And I see no other errors

  Scenario: The client chooses the expression to compile
    Given I have the following code
      """
      final class RuleController
      {
        public function __invoke(Request $request): void
        {
          (new ExpressionLanguage())->compile((string) $request->query->get('rule'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                                         |
      | TaintedEval | Detected tainted code passed to eval or similar |
    And I see no other errors

  Scenario: The client input is only the value of a variable of the expression
    Given I have the following code
      """
      final class RuleController
      {
        public function __invoke(Request $request): void
        {
          (new ExpressionLanguage())->evaluate('age > 18', ['age' => (string) $request->query->get('age')]);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The methods of ExpressionLanguage keep their types
    Given I have the following code
      """
      function compile(ExpressionLanguage $language): string
      {
        $language->lint('age > 18', ['age']);

        return $language->compile($language->parse('age > 18', ['age']), ['age']);
      }
      """
    When I run Psalm
    Then I see no errors
