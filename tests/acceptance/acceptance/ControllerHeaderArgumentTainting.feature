@symfony-8
Feature: Controller arguments tainted by the headers of the request

  Scenario: A header given as an argument is displayed
    Given I have issue handlers "UnusedClass,PossiblyUnusedMethod" suppressed
    And I have Symfony plugin enabled
    And I have the following code
      """
      <?php

      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\HttpKernel\Attribute\MapRequestHeader;

      final class PostController
      {
        public function show(#[MapRequestHeader] string $referer): Response
        {
          return new Response($referer);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors
