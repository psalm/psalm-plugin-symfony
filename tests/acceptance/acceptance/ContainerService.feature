@symfony-common
Feature: Container service
  Detect ContainerInterface::get() result type

  Background:
    Given I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use \Symfony\Component\DependencyInjection\ContainerInterface;

      final class SomeService
      {
        public function do(): void {}
      }
      """

  Scenario: Asserting psalm recognizes return type of service got via 'ContainerInterface::get()'
    Given I have the following code
      """
      final class App
      {
        public function __invoke(ContainerInterface $container): void
        {
          $container->get(SomeService::class)->do();
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Asserting psalm recognizes return type of service got via 'ContainerInterface::get()'.
    Given I have the following code
      """
      final class App
      {
        public function __invoke(ContainerInterface $container): void
        {
          $container->get(SomeService::class)->nosuchmethod();
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                         |
      | UndefinedMethod | Method SomeService::nosuchmethod does not exist |
    And I see no other errors

  Scenario: Container get(self::class) should not crash
    Given I have the following code
      """
      final class App
      {
        public function index(ContainerInterface $container): void
        {
          $container->get(self::class)->index();
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                       |
      | MixedMethodCall | Cannot determine the methods of the object on the left hand side of this expression (object) |
    And I see no other errors

  Scenario: A more specific service type from another plugin is kept without container XML
    Given I have the following config
      """
      <psalm errorLevel="1" findUnusedCode="false">
        <projectFiles><file name="App.php"/></projectFiles>
        <plugins>
          <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin"/>
          <plugin filename="ServiceType.php"/>
        </plugins>
      </psalm>
      """
    And I have the following code in "ServiceType.php"
      """
      <?php
      use Psalm\Plugin\EventHandler\Event\MethodReturnTypeProviderEvent;
      use Psalm\Plugin\EventHandler\MethodReturnTypeProviderInterface;
      use Psalm\Type;
      use Psalm\Type\Union;

      final class ServiceType implements MethodReturnTypeProviderInterface
      {
          public static function getClassLikeNames(): array
          {
              return [Psr\Container\ContainerInterface::class];
          }

          public static function getMethodReturnType(MethodReturnTypeProviderEvent $event): ?Union
          {
              return $event->getMethodNameLowercase() === 'get' ? Type::parseString('Renderer') : null;
          }
      }
      """
    And I have the following code in "App.php"
      """
      <?php
      interface RendererInterface {}
      final class Renderer implements RendererInterface {
          public function render(): string { return 'rendered'; }
      }

      function render(Psr\Container\ContainerInterface $container): string {
          return $container->get(RendererInterface::class)->render();
      }
      """
    When I run Psalm
    Then I see no errors
