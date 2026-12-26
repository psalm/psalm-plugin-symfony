@symfony-common
Feature: Controller arguments tainted by the request

  Background:
    Given I have issue handlers "UnusedVariable,UnusedClass,PossiblyUnusedMethod,PossiblyUnusedProperty,PossiblyUnusedParam,MissingConstructor,PropertyNotSetInConstructor" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
      use Symfony\Component\HttpKernel\Attribute\MapQueryString;
      use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
      use Symfony\Component\Routing\Attribute\Route;
      use Symfony\Component\Routing\Requirement\Requirement;
      use Symfony\Component\Serializer\Attribute\Ignore;
      """

  Scenario Outline: A parameter of the route path is displayed
    Given I have the following code
      """
      final class PostController
      {
        #[Route(<route>)]
        public function show(string $slug): Response
        {
          return new Response($slug);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors
    Examples:
      | route                                                                     |
      | '/posts/{slug}'                                                           |
      | path: '/posts/{!slug}'                                                    |
      | '/posts/{slug?none}'                                                      |
      | ['en' => '/posts/{slug}', 'be' => '/dopisy/{slug}']                       |
      | '/posts/{slug}', requirements: ['slug' => '.+']                           |
      | '/posts/{slug<[a-z]+>}', requirements: ['slug' => Requirement::CATCH_ALL] |

  Scenario Outline: The requirement of a route parameter lets no HTML through
    Given I have the following code
      """
      final class PostController
      {
        #[Route(<route>)]
        public function show(string $slug): Response
        {
          return new Response($slug);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors
    Examples:
      | route                                                              |
      | '/posts/{slug<[a-z0-9-]+>}'                                        |
      | '/posts/{slug<\d{4}>}'                                             |
      | '/posts/{slug}', requirements: ['slug' => '[a-z0-9-]+']            |
      | '/posts/{slug}', requirements: ['slug' => '^draft\|published$']     |
      | '/posts/{slug}', requirements: ['slug' => Requirement::ASCII_SLUG] |

  Scenario: One of the routes has no requirement
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/posts/{slug<[a-z]+>}')]
        #[Route('/articles/{slug}')]
        public function show(string $slug): Response
        {
          return new Response($slug);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: Arguments that are not a string of the client
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/posts/{id}')]
        public function show(int $id, string $format = 'html'): Response
        {
          return new Response($id.$format);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A parameter of the route prefix of the class is displayed
    Given I have the following code
      """
      #[Route('/{blog}')]
      final class PostController
      {
        #[Route('/posts')]
        public function show(string $blog): Response
        {
          return new Response($blog);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The class has the requirement of the parameter
    Given I have the following code
      """
      #[Route(requirements: ['slug' => '[a-z]+'])]
      final class PostController
      {
        #[Route('/posts/{slug}')]
        public function show(string $slug): Response
        {
          return new Response($slug);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A parameter of the route of an invokable controller is displayed
    Given I have the following code
      """
      #[Route('/posts/{slug}')]
      final class PostController
      {
        public function __invoke(string $slug): Response
        {
          return new Response($slug);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: A route parameter without a requirement is used as a file name
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/posts/{slug}')]
        public function show(string $slug): void
        {
          unlink('/posts/'.$slug);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedFile | Detected tainted file handling |
    And I see no other errors

  Scenario: A query parameter is displayed
    Given I have the following code
      """
      final class PostController
      {
        public function show(#[MapQueryParameter] string $q): Response
        {
          return new Response($q);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: An item of an array query parameter is displayed
    Given I have the following code
      """
      final class PostController
      {
        public function show(#[MapQueryParameter] array $tags): Response
        {
          return new Response((string) ($tags['a'] ?? ''));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The regexp of a query parameter lets no HTML through
    Given I have the following code
      """
      final class PostController
      {
        public function show(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
        {
          return new Response($q);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario Outline: A promoted property of a mapped object is displayed
    Given I have the following code
      """
      final class Comment
      {
        public function __construct(public readonly string $text) {}
      }

      final class PostController
      {
        public function show(#[<attribute>] Comment $comment): Response
        {
          return new Response($comment->text);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors
    Examples:
      | attribute         |
      | MapQueryString    |
      | MapRequestPayload |

  Scenario: A mapped object of an immutable class is displayed
    Given I have the following code
      """
      /** @psalm-immutable */
      final class Comment
      {
        public function __construct(public readonly string $text) {}
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->text);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: A public property of a mapped object is displayed
    Given I have the following code
      """
      abstract class Message
      {
        public string $text = '';
      }

      final class Comment extends Message {}

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->text);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: What a setter of a mapped object is given is displayed
    Given I have the following code
      """
      final class Comment
      {
        private string $text = '';

        public function setText(string $text): void
        {
          $this->text = $text;
        }

        public function getText(): string
        {
          return $this->text;
        }
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->getText());
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: A setter of a mapped object escapes what it is given
    Given I have the following code
      """
      final class Comment
      {
        private string $text = '';

        public function setText(string $text): void
        {
          $this->text = htmlspecialchars($text, ENT_QUOTES);
        }

        public function getText(): string
        {
          return $this->text;
        }
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->getText());
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A property the client can't set is displayed
    Given I have the following code
      """
      final class Comment
      {
        private string $state = 'new';

        public function __construct(public readonly string $text) {}

        public function getState(): string
        {
          return $this->state;
        }
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->getState());
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A property of an object a mapped object holds is displayed
    Given I have the following code
      """
      final class Author
      {
        public function __construct(public readonly string $name, public readonly ?Author $parent = null) {}
      }

      final class Comment
      {
        /** @param list<Author> $authors */
        public function __construct(public readonly array $authors) {}
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->authors[0]->name ?? '');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: An immutable object a mapped object holds is displayed
    Given I have the following code
      """
      /** @psalm-immutable */
      final class Author
      {
        public function __construct(public readonly string $name) {}
      }

      final class Comment
      {
        public function __construct(public readonly Author $author) {}
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->author->name);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The regexp of an array query parameter is not checked
    Given I have the following code
      """
      final class PostController
      {
        public function show(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] array $tags): Response
        {
          return new Response((string) ($tags['a'] ?? ''));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: Another filter replaces the regexp of a query parameter
    Given I have the following code
      """
      final class PostController
      {
        public function show(#[MapQueryParameter(filter: \FILTER_SANITIZE_URL, options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
        {
          return new Response($q);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The regexp filter is given with the regexp of a query parameter
    Given I have the following code
      """
      final class PostController
      {
        public function show(#[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
        {
          return new Response($q);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: An optional query parameter takes the path parameter of its name
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/{q}')]
        public function show(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] ?string $q): Response
        {
          return new Response($q ?? '');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: A public property of a mapped object has a setter escaping it
    Given I have the following code
      """
      final class Comment
      {
        public string $text = '';

        public function setText(string $text): void
        {
          $this->text = htmlspecialchars($text, ENT_QUOTES);
        }
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->text);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: Properties of a mapped object the serializer ignores are displayed
    Given I have the following code
      """
      final class Comment
      {
        #[Ignore]
        public string $state = 'new';

        public function __construct(#[Ignore] public readonly string $ip = '') {}
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->state.$comment->ip);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: What an adder of a mapped object is given is displayed
    Given I have the following code
      """
      final class Comment
      {
        /** @var list<string> */
        private array $tags = [];

        public function addTag(string $tag): void
        {
          $this->tags[] = $tag;
        }

        public function removeTag(string $tag): void
        {
          $this->tags = array_values(array_diff($this->tags, [$tag]));
        }

        /** @return list<string> */
        public function getTags(): array
        {
          return $this->tags;
        }
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->getTags()[0] ?? '');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: A parameter of the route of an inherited invokable controller is displayed
    Given I have the following code
      """
      abstract class BaseController
      {
        public function __invoke(string $slug): Response
        {
          return new Response($slug);
        }
      }

      #[Route('/posts/{slug}')]
      final class PostController extends BaseController {}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario Outline: A container parameter is the requirement of a route parameter, without a container
    Given I have the following code
      """
      final class PostController
      {
        #[Route(<route>)]
        public function show(string $_locale): Response
        {
          return new Response($_locale);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors
    Examples:
      | route                                                                |
      | '/{_locale<%app.supported_locales%>}'                                |
      | '/{_locale}', requirements: ['_locale' => '%app.supported_locales%'] |

  Scenario: The argument of a private method is not given by the request
    Given I have the following code
      """
      final class PostController
      {
        private function show(#[MapQueryParameter] string $q): Response
        {
          return new Response($q);
        }

        public function index(): Response
        {
          return $this->show('safe');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A required query parameter never takes the path parameter of its name
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/{q}')]
        public function show(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
        {
          return new Response($q);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A method with two required parameters is not the setter of a mapped object
    Given I have the following code
      """
      final class Comment
      {
        public string $text = '';

        public function setText(string $text, string $language): void
        {
          $this->text = htmlspecialchars($language.$text, ENT_QUOTES);
        }
      }

      final class PostController
      {
        public function show(#[MapRequestPayload] Comment $comment): Response
        {
          return new Response($comment->text);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The attributes extend those of Symfony
    Given I have the following code
      """
      #[Attribute(Attribute::TARGET_METHOD)]
      final class PostRoute extends Route {}

      #[Attribute(Attribute::TARGET_PARAMETER)]
      final class Payload extends MapRequestPayload {}

      final class Comment
      {
        public string $text = '';
      }

      final class PostController
      {
        #[PostRoute('/posts/{slug}')]
        public function show(string $slug): Response
        {
          return new Response($slug);
        }

        public function create(#[Payload] Comment $comment): Response
        {
          return new Response($comment->text);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors
