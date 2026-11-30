@symfony-common
Feature: Twig objects of unknown classes
  An object whose class the analysis can't tell gives for an attribute what an object of any class having it gives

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

      /** @psalm-suppress MissingReturnType, InvalidReturnType, MixedReturnStatement */
      function unknown(): mixed { return rand(0, 1) === 1 ? new User() : null; }
      function anObject(): object { return new User(); }
      /** @psalm-suppress MissingReturnType */
      function undeclared() { return new User(); }

      /** @psalm-api */
      final class Holder
      {
          /** @var mixed */
          public $unknown;
          public ?object $object = null;
          /** @var array<string, mixed> */
          public array $items = [];
          public string $title = '';

          /** @psalm-suppress MissingReturnType */
          public function getUndeclared()
          {
              return new User();
          }

          public function getSelf(): static
          {
              return $this;
          }
      }

      /** @psalm-api */
      final class Bag
      {
          private string $value = '';
          public function set(string $value): void { $this->value = $value; }
          public function __get(string $name): string { return $this->value; }
          public function __isset(string $name): bool { return true; }
          public function __call(string $name, array $arguments): string { return $this->value; }
      }

      /** @psalm-api */
      interface Marker {}
      """

  Scenario Outline: A tainted property of an object of an unknown class is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => <value>]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | value                                    |
      | unknown()                                |
      | anObject()                               |
      | undeclared()                             |
      | rand(0, 1) === 1 ? unknown() : 'literal' |

  Scenario: A tainted property of an object of an unknown class is displayed with autoescaping on
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => unknown()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.name }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Another property of an object of an unknown class is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => unknown()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.id|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario Outline: A value that is not an object has no property
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => <value>]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | value            |
      | 'literal'        |
      | 1                |
      | null             |
      | rand(0, 1) === 1 |

  Scenario: A property of an object of a known class is not that of another class
    Given I have the following code
      """
      $holder = new Holder();
      echo twig()->render('index.html.twig', ['value' => $holder]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.title|raw }}</h1>
      {{ value.name|raw }}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario Outline: A tainted property of the items of a value of an unknown type is displayed in a loop with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['values' => <values>]);
      """
    And I have the following "index.html.twig" template
      """
      {% for value in values %}<p>{{ value.name|raw }}</p>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | values                   |
      | unknown()                |
      | [unknown()]              |
      | [anObject(), 1]          |

  Scenario Outline: A tainted property of an object of an unknown class held by an object parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['holder' => new Holder()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ holder.<attribute>.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | attribute    |
      | unknown      |
      | object       |
      | undeclared   |
      | undeclared() |
      | self.unknown |

  Scenario: A tainted property of the items of an unknown type of an object parameter is displayed in a loop with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['holder' => new Holder()]);
      """
    And I have the following "index.html.twig" template
      """
      {% for item in holder.items %}<p>{{ item.name|raw }}</p>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of a chain of objects of unknown classes is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => unknown()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.anything.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: What a getter or a method of an object of an unknown class returns, tainted, is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class Account
      {
          private string $label = '';
          public function setLabel(string $label): void { $this->label = $label; }
          public function getLabel(): string { return $this->label; }
      }
      /** @psalm-api */
      final class OtherAccount
      {
          public function getLabel(): string { return 'literal'; }
      }
      $account = new Account();
      $account->setLabel(untrusted());
      echo twig()->render('index.html.twig', ['value' => unknown()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.<attribute>|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | attribute  |
      | label      |
      | label()    |
      | getLabel() |

  Scenario Outline: What the magic methods of an object of an unknown class return is displayed with only the raw filter
    Given I have the following code
      """
      $bag = new Bag();
      $bag->set(untrusted());
      echo twig()->render('index.html.twig', ['value' => unknown()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.<attribute>|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | attribute       |
      | anythingAtAll   |

  Scenario Outline: A tainted property of an object of a context of an unknown type is displayed with only the raw filter
    Given I have the following code
      """
      /** @return array<string, object> */
      function context(): array { return ['value' => new User()]; }
      /** @return array<string, mixed> */
      function mixedContext(): array { return ['value' => new User()]; }
      /** @return array{title: string, ...<string, object>} */
      function openContext(): array { return ['title' => '', 'value' => new User()]; }
      echo twig()->render('index.html.twig', <context>);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | context           |
      | context()         |
      | mixedContext()    |
      | openContext()     |
      | (array) unknown() |

  Scenario: A known variable of an open context is not any object
    Given I have the following code
      """
      /** @return array{title: string, ...<string, object>} */
      function openContext(): array { return ['title' => '', 'value' => new User()]; }
      echo twig()->render('index.html.twig', openContext());
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ title.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of an object of an unknown class given to an included template is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => unknown()]);
      """
    And I have the following "index.html.twig" template
      """
      {% include 'part.html.twig' with {given: value} only %}
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ given.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of a class of an intersection is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      class Person { public string $label = ''; }
      /** @return Marker&Person */
      function person() { throw new RuntimeException(); }
      $person = new Person();
      $person->label = untrusted();
      echo twig()->render('index.html.twig', ['value' => person()]);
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
