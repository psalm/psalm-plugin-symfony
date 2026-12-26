@symfony-common
Feature: Controller arguments whose requirements are parameters of the container

  Background:
    Given I have the following config
      """
      <?xml version="1.0"?>
      <psalm errorLevel="1">
        <projectFiles>
          <directory name="."/>
          <ignoreFiles> <directory name="../../vendor"/> </ignoreFiles>
        </projectFiles>
        <plugins>
          <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
            <containerXml>../../tests/acceptance/container.xml</containerXml>
          </pluginClass>
        </plugins>
        <issueHandlers>
          <UnusedClass errorLevel="info"/>
          <PossiblyUnusedMethod errorLevel="info"/>
        </issueHandlers>
      </psalm>
      """
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\Routing\Attribute\Route;

      """

  Scenario: The parameter lets no HTML through
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/{_locale<%app.supported_locales%>}')]
        public function show(string $_locale): Response
        {
          return new Response($_locale);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The parameter lets HTML through
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/{value}', requirements: ['value' => '%app.any_value%'])]
        public function show(string $value): Response
        {
          return new Response($value);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: The parameter is not in the container
    Given I have the following code
      """
      final class PostController
      {
        #[Route('/{value<%app.unknown%>}')]
        public function show(string $value): Response
        {
          return new Response($value);
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors
