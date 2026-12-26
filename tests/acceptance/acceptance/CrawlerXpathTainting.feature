@symfony-common
Feature: Crawler XPath tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\DomCrawler\Crawler;
      use Symfony\Component\HttpFoundation\Request;
      """

  Scenario: The client chooses a part of the XPath expression
    Given I have the following code
      """
      final class SearchController
      {
        public function __invoke(Request $request): void
        {
          (new Crawler('<p>content</p>'))->filterXPath('//p[@id="'.(string) $request->query->get('id').'"]');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type         | Message                      |
      | TaintedXpath | Detected tainted xpath query |
    And I see no other errors

  Scenario: The XPath expression is a literal
    Given I have the following code
      """
      final class SearchController
      {
        public function __invoke(Request $request): void
        {
          (new Crawler((string) $request->query->get('html')))->filterXPath('//p');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The methods of Crawler keep their types
    Given I have the following code
      """
      /** @return list<string> */
      function names(Crawler $crawler): array
      {
        $names = [$crawler->filterXPath('//p')->first()->text()];
        foreach ($crawler->filterXPath('//p') as $node) {
          $names[] = $node->nodeName;
        }

        return $names;
      }
      """
    When I run Psalm
    Then I see no errors
