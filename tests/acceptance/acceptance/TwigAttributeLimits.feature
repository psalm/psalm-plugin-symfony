@symfony-common
Feature: Limits of the Twig attributes
  The objects of more classes, the methods with more overrides and the chains of more attributes than the analysis
  resolves give what any class gives

  Background:
    Given I have the following config
      """
      <?xml version="1.0"?>
      <psalm errorLevel="8" findUnusedCode="false">
        <projectFiles>
          <directory name="."/>
          <directory name="templates"/>
          <ignoreFiles allowMissingFiles="true">
            <directory name="../../vendor" />
            <directory name="./cache" />
          </ignoreFiles>
        </projectFiles>
        <fileExtensions>
           <extension name=".php" />
           <extension name=".twig" checker="../../src/Twig/TemplateFileAnalyzer.php" scanner="../../src/Twig/TemplateFileScanner.php"/>
        </fileExtensions>
        <plugins>
          <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin" />
        </plugins>
      </psalm>
      """
    And I have the following code preamble
      """
      <?php

      use Twig\Environment;

      /**
       * @psalm-suppress InvalidReturnType
       * @return Environment
       * @psalm-capabilities read-props
       */
      function twig() {}

      /** @psalm-capabilities read-globals */
      function untrusted(): string
      {
          return is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      }

      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = untrusted();

      /** @psalm-api */
      final class Deep3 { public ?User $user = null; }
      /** @psalm-api */
      final class Deep2 { public ?Deep3 $c = null; }
      /** @psalm-api */
      final class Deep1 { public ?Deep2 $b = null; }
      /** @psalm-api */
      final class Deep { public ?Deep1 $a = null; }
      """

  Scenario Outline: What one of the many overrides of a getter of an object parameter returns, tainted, is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      class Named
      {
          public function getLabel(): string { return ''; }
          public function getTitle(): string { return ''; }
      }
      /** @psalm-api */
      final class Named1 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '1'; }
          #[\Override]
          public function getTitle(): string { return '1'; }
      }
      /** @psalm-api */
      final class Named2 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '2'; }
          #[\Override]
          public function getTitle(): string { return '2'; }
      }
      /** @psalm-api */
      final class Named3 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '3'; }
          #[\Override]
          public function getTitle(): string { return '3'; }
      }
      /** @psalm-api */
      final class Named4 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '4'; }
          #[\Override]
          public function getTitle(): string { return '4'; }
      }
      /** @psalm-api */
      final class Named5 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '5'; }
          #[\Override]
          public function getTitle(): string { return '5'; }
      }
      /** @psalm-api */
      final class Named6 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '6'; }
          #[\Override]
          public function getTitle(): string { return '6'; }
      }
      /** @psalm-api */
      final class Named7 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '7'; }
          #[\Override]
          public function getTitle(): string { return '7'; }
      }
      /** @psalm-api */
      final class Named8 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '8'; }
          #[\Override]
          public function getTitle(): string { return '8'; }
      }
      /** @psalm-api */
      final class Named9 extends Named
      {
          #[\Override]
          public function getLabel(): string { return untrusted(); }
          #[\Override]
          public function getTitle(): string { return '9'; }
      }
      function named(): Named { return new Named9(); }
      echo twig()->render('index.html.twig', ['value' => named()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <expression>|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | expression       |
      | value.label      |
      | value.label()    |
      | value.getLabel() |

  Scenario: What another getter with many overrides returns is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      class Named
      {
          public function getLabel(): string { return ''; }
          public function getTitle(): string { return ''; }
      }
      /** @psalm-api */
      final class Named1 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '1'; }
          #[\Override]
          public function getTitle(): string { return '1'; }
      }
      /** @psalm-api */
      final class Named2 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '2'; }
          #[\Override]
          public function getTitle(): string { return '2'; }
      }
      /** @psalm-api */
      final class Named3 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '3'; }
          #[\Override]
          public function getTitle(): string { return '3'; }
      }
      /** @psalm-api */
      final class Named4 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '4'; }
          #[\Override]
          public function getTitle(): string { return '4'; }
      }
      /** @psalm-api */
      final class Named5 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '5'; }
          #[\Override]
          public function getTitle(): string { return '5'; }
      }
      /** @psalm-api */
      final class Named6 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '6'; }
          #[\Override]
          public function getTitle(): string { return '6'; }
      }
      /** @psalm-api */
      final class Named7 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '7'; }
          #[\Override]
          public function getTitle(): string { return '7'; }
      }
      /** @psalm-api */
      final class Named8 extends Named
      {
          #[\Override]
          public function getLabel(): string { return '8'; }
          #[\Override]
          public function getTitle(): string { return '8'; }
      }
      /** @psalm-api */
      final class Named9 extends Named
      {
          #[\Override]
          public function getLabel(): string { return untrusted(); }
          #[\Override]
          public function getTitle(): string { return '9'; }
      }
      function named(): Named { return new Named9(); }
      echo twig()->render('index.html.twig', ['value' => named()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.title|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of one of the many classes of an object parameter is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class Kind1 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind2 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind3 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind4 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind5 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind6 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind7 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind8 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind9 { public string $label = ''; public string $title = ''; }
      /** @return Kind1|Kind2|Kind3|Kind4|Kind5|Kind6|Kind7|Kind8|Kind9 */
      function kind(): object { return new Kind9(); }
      $kind = new Kind9();
      $kind->label = untrusted();
      echo twig()->render('index.html.twig', ['value' => kind()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.label|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: Another property of one of the many classes of an object parameter is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class Kind1 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind2 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind3 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind4 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind5 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind6 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind7 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind8 { public string $label = ''; public string $title = ''; }
      /** @psalm-api */
      final class Kind9 { public string $label = ''; public string $title = ''; }
      /** @return Kind1|Kind2|Kind3|Kind4|Kind5|Kind6|Kind7|Kind8|Kind9 */
      function kind(): object { return new Kind9(); }
      $kind = new Kind9();
      $kind->label = untrusted();
      echo twig()->render('index.html.twig', ['value' => kind()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.title|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario Outline: A tainted property of an object of a long chain of attributes is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => new Deep()]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ given.name|raw }}</h1>
      """
    And I have the following "deep.html.twig" template
      """
      <h1>{{ given.user.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | template                                                                                     |
      | {{ value.a.b.c.user.name\|raw }}                                                             |
      | {% set given = value.a.b.c.user %}{{ given.name\|raw }}                                      |
      | {% set given = value.a.b %}{{ given.c.user.name\|raw }}                                      |
      | {% include 'part.html.twig' with {given: value.a.b.c.user} only %}                           |
      | {% include 'deep.html.twig' with {given: value.a.b.c} only %}                                |
      | {% macro show(given) %}{{ given.user.name\|raw }}{% endmacro %}{{ _self.show(value.a.b.c) }} |

  Scenario: A tainted property of an object of a long chain of attributes is displayed with autoescaping on
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => new Deep()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.a.b.c.user.name }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Another property of an object of a long chain of attributes is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => new Deep()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.a.b.c.user.id|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario Outline: A tainted property of the objects of the items of the items of a parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['rows' => [[$user]]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for row in rows %}{% for cell in row %}<p>{{ cell.<attribute>|raw }}</p>{% endfor %}{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | attribute |
      | name      |

  Scenario: Another property of the objects of the items of the items of a parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['rows' => [[$user]]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for row in rows %}{% for cell in row %}<p>{{ cell.id|raw }}</p>{% endfor %}{% endfor %}
      """
    When I run Psalm with taint analysis
    And I see no errors
