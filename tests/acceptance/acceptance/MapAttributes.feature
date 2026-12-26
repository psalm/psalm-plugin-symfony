@symfony-common @php-8
Feature: MapQueryString and MapRequestPayload

  Scenario: MapQueryString DTO constructor is not reported as unused
    Given I have Symfony plugin enabled
    And I have the following code
      """
      <?php
      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\HttpKernel\Attribute\MapQueryString;
      use Symfony\Component\Routing\Attribute\Route;

      final class SearchQuery
      {
        public function __construct(public readonly string $q = '') {}
      }

      final class SearchController
      {
        #[Route('/search')]
        public function search(#[MapQueryString] SearchQuery $query): Response
        {
          return new Response(htmlspecialchars($query->q, ENT_QUOTES));
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: MapRequestPayload DTO constructor is not reported as unused
    Given I have Symfony plugin enabled
    And I have the following code
      """
      <?php
      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
      use Symfony\Component\Routing\Attribute\Route;

      final class CreateUserInput
      {
        public function __construct(public readonly string $name) {}
      }

      final class UserController
      {
        #[Route('/users', methods: ['POST'])]
        public function create(#[MapRequestPayload] CreateUserInput $input): Response
        {
          return new Response(htmlspecialchars($input->name, ENT_QUOTES));
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Nested DTO constructor is not reported as unused
    Given I have Symfony plugin enabled
    And I have the following code
      """
      <?php
      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
      use Symfony\Component\Routing\Attribute\Route;

      final class Address
      {
        public function __construct(public readonly string $city) {}
      }

      final class CreateUserInput
      {
        public function __construct(public readonly Address $address) {}
      }

      final class UserController
      {
        #[Route('/users', methods: ['POST'])]
        public function create(#[MapRequestPayload] CreateUserInput $input): Response
        {
          return new Response(htmlspecialchars($input->address->city, ENT_QUOTES));
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Self-Referencing DTO does not cause infinite loop
    Given I have Symfony plugin enabled
    And I have the following code
      """
      <?php
      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
      use Symfony\Component\Routing\Attribute\Route;

      final class Node
      {
        public function __construct(
          public string $name = '',
          public ?Node $parent = null
        ) {}

        public function __toString(): string
        {
          return $this->name;
        }

        public function unused(): void {}
      }

      final class UserController
      {
        #[Route('/foo', methods: ['POST'])]
        public function create(#[MapRequestPayload] Node $node): Response
        {
          return new Response(htmlspecialchars((string) $node->parent, ENT_QUOTES));
        }
        public function unused(): void {}
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Issue | Message |
      | PossiblyUnusedMethod | Cannot find any calls to method Node::unused           |
      | PossiblyUnusedMethod | Cannot find any calls to method UserController::unused |

    And I see no other errors

  Scenario: DTO of an unused controller method is reported as unused
    Given I have Symfony plugin enabled
    And I have the following code
      """
      <?php
      use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

      final class Input
      {
        public function __construct(public readonly string $name) {}
      }

      final class Controller
      {
        public function notRouted(#[MapRequestPayload] Input $input): string
        {
          return $input->name;
        }
      }

      function test(): Controller
      {
        return new Controller();
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                                 |
      | PossiblyUnusedMethod | Cannot find any calls to method Controller::notRouted   |
      | UnusedClass          | Class Input is never used                               |
    And I see no other errors
