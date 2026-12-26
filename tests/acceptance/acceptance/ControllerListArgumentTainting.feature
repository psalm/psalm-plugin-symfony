@symfony-7 @symfony-8
Feature: Controller arguments holding a list of objects tainted by the request

  Scenario: An object of a mapped list is displayed
    Given I have issue handlers "UnusedClass,PossiblyUnusedMethod" suppressed
    And I have Symfony plugin enabled
    And I have the following code
      """
      <?php

      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

      final class Comment
      {
        public function __construct(public readonly string $text) {}
      }

      final class PostController
      {
        /** @param list<Comment> $comments */
        public function show(#[MapRequestPayload(type: Comment::class)] array $comments): Response
        {
          return new Response($comments[0]->text ?? '');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors
