@symfony-common
Feature: Kernel

  Background:
    Given I have Symfony plugin enabled

  Scenario: MixedOperand error about $environment is not raised
    Given I have the following code
      """
      <?php

      use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
      use Symfony\Component\HttpKernel\Kernel as BaseKernel;
      use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

      abstract class Kernel extends BaseKernel
      {
          use MicroKernelTrait;

          protected function configureContainer(ContainerConfigurator $container): void
          {
              $container->import('../config/{packages}/' . $this->environment . '/*.yaml');
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: the kernel and the methods that Symfony calls on it are used, though no analysed file creates it
    Given I have the following code
      """
      <?php

      use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
      use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
      use Symfony\Component\HttpKernel\Kernel as BaseKernel;
      use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

      abstract class AppKernel extends BaseKernel
      {
          use MicroKernelTrait;
      }

      final class Kernel extends AppKernel
      {
          public function __construct(string $environment)
          {
              parent::__construct($environment, false);
          }

          private function configureContainer(ContainerConfigurator $container): void
          {
              $container->import('../config/services.yaml');
          }

          private function configureRoutes(RoutingConfigurator $routes): void
          {
              $routes->import('../config/routes.yaml');
          }

          public function dead(): void {}

          private function deadPrivate(): void {}
      }

      abstract class DeadKernel extends BaseKernel {}

      final class KernelOfAnotherLibrary {}
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                                         |
      | PossiblyUnusedMethod | Cannot find any calls to method Kernel::dead                    |
      | UnusedMethod         | Cannot find any calls to private method Kernel::deadPrivate     |
      | UnusedClass          | Class DeadKernel is never used                                  |
      | UnusedClass          | Class KernelOfAnotherLibrary is never used                      |
    And I see no other errors
