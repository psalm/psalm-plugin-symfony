@symfony-7 @symfony-8
Feature: Controller arguments tainted by the request, with the syntax Symfony has since 7.1

  Background:
    Given I have issue handlers "UnusedClass,PossiblyUnusedMethod,PossiblyUnusedParam,UnusedParam" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
      use Symfony\Component\Routing\Attribute\Route;

      """

  Scenario: An object of a mapped list is displayed
    Given I have the following code
      """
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

  Scenario: A string of a mapped list is displayed
    Given I have the following code
      """
      final class PostController
      {
        /** @param list<string> $tags */
        public function show(#[MapRequestPayload(type: 'string')] array $tags): Response
        {
          return new Response($tags[0] ?? '');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The argument a route parameter is mapped to is displayed
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/posts/{slug:post}')]
        public function show(string $post): Response
        {
          return new Response($post);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The requirement of a mapped route parameter lets no HTML through
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/posts/{slug:post<[a-z]+>}')]
        public function show(string $post): Response
        {
          return new Response($post);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A mapped route parameter is not given to the argument of its name
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/posts/{slug:post}')]
        public function show(string $slug = ''): Response
        {
          return new Response($slug);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The property a route parameter is mapped to is displayed
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/posts/{slug:post.slug}')]
        public function show(array $post): Response
        {
          return new Response((string) ($post['slug'] ?? ''));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors
