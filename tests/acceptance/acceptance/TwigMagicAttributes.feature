@symfony-common
Feature: Twig magic attributes
  An attribute that isn't a property or a method of an object gives what the magic methods Twig calls for it return, and
  what the attribute providers of other plugins give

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
            <file name="./AccessorProvider.php" />
          </ignoreFiles>
        </projectFiles>
        <fileExtensions>
           <extension name=".php" />
           <extension name=".twig" checker="../../src/Twig/TemplateFileAnalyzer.php" scanner="../../src/Twig/TemplateFileScanner.php"/>
        </fileExtensions>
        <plugins>
          <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin" />
          <plugin filename="AccessorProvider.php" />
        </plugins>
        <issueHandlers>
          <UnusedVariable errorLevel="info"/>
          <MissingPureAnnotation errorLevel="info"/>
          <MissingImmutableAnnotation errorLevel="info"/>
        </issueHandlers>
      </psalm>
      """
    And I have the following code in "AccessorProvider.php"
      """
      <?php

      use Psalm\Codebase;
      use Psalm\Internal\Codebase\TaintFlowGraph;
      use Psalm\Internal\DataFlow\DataFlowNode;
      use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
      use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
      use Psalm\Storage\ClassLikeStorage;
      use Psalm\SymfonyPsalmPlugin\Twig\AttributeProviderInterface;
      use Psalm\SymfonyPsalmPlugin\Twig\Context;

      /**
       * The attribute `name` of an object gives what its method get_name() returns
       */
      final class AccessorProvider implements AfterCodebasePopulatedInterface, AttributeProviderInterface
      {
          public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
          {
              Context::addAttributeProvider(self::class);
          }

          public static function getAttributeSources(Codebase $codebase, TaintFlowGraph $graph, ?ClassLikeStorage $class, string $attribute): array
          {
              $methodId = $class?->declaring_method_ids['get_'.strtolower($attribute)] ?? null;
              if (null === $methodId) {
                  return [];
              }

              $method = $codebase->methods->getStorage($methodId);

              return [[DataFlowNode::getForMethodReturn($codebase->methods->getCasedMethodId($methodId), $method), $method->return_type]];
          }
      }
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
      """

  Scenario Outline: What the __get of an object parameter returns is displayed
    Given I have the following code
      """
      /** @psalm-api */
      final class Bag
      {
          private string $value = '';

          public function set(string $value): void
          {
              $this->value = $value;
          }

          public function __get(string $name): string
          {
              return $this->value;
          }

          public function __isset(string $name): bool
          {
              return true;
          }
      }

      $bag = new Bag();
      $bag->set(untrusted());
      echo twig()->render('index.html.twig', ['bag' => $bag]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <expression> }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | expression                      |
      | bag.extra\|raw                  |
      | attribute(bag, 'extra')\|raw    |

  Scenario: What the __get of an object parameter returns is displayed with autoescaping on
    Given I have the following code
      """
      /** @psalm-api */
      final class Bag
      {
          private string $value = '';

          public function set(string $value): void
          {
              $this->value = $value;
          }

          public function __get(string $name): string
          {
              return $this->value;
          }

          public function __isset(string $name): bool
          {
              return true;
          }
      }

      $bag = new Bag();
      $bag->set(untrusted());
      echo twig()->render('index.html.twig', ['bag' => $bag]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ bag.extra }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario Outline: A public property and a method call of an object parameter don't give what its __get returns
    Given I have the following code
      """
      /** @psalm-api */
      final class Bag
      {
          public string $title = 'literal';

          private string $value = '';

          public function set(string $value): void
          {
              $this->value = $value;
          }

          public function getName(): string
          {
              return 'literal';
          }

          public function __get(string $name): string
          {
              return $this->value;
          }

          public function __isset(string $name): bool
          {
              return true;
          }
      }

      $bag = new Bag();
      $bag->set(untrusted());
      echo twig()->render('index.html.twig', ['bag' => $bag]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <expression>|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | expression |
      | bag.title  |
      | bag.name() |

  Scenario Outline: The property the flow of the __get of an object parameter reads is displayed
    Given I have the following code
      """
      /** @psalm-api */
      abstract class Record
      {
          /** @psalm-flow ($value) -> $this->$name */
          abstract public function set(string $name, string $value): void;

          /** @psalm-flow $this->$name -> return */
          abstract public function __get(string $name): string;

          abstract public function __isset(string $name): bool;
      }

      /** @psalm-suppress InvalidReturnType */
      function record(): Record {}

      $record = record();
      $record->set('title', untrusted());
      echo twig()->render('index.html.twig', ['record' => $record]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <expression> }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | expression                         |
      | record.title\|raw                  |
      | attribute(record, 'title')\|raw    |

  Scenario Outline: Another property than the one the flow of the __get of an object parameter reads is displayed
    Given I have the following code
      """
      /** @psalm-api */
      abstract class Record
      {
          /** @psalm-flow ($value) -> $this->$name */
          abstract public function set(string $name, string $value): void;

          /** @psalm-flow $this->$name -> return */
          abstract public function __get(string $name): string;

          abstract public function __isset(string $name): bool;
      }

      /** @psalm-suppress InvalidReturnType */
      function record(): Record {}

      $record = record();
      $record->set('title', untrusted());
      echo twig()->render('index.html.twig', ['record' => $record]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <expression>|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | expression   |
      | record.other |

  Scenario Outline: The property of a numeric name that the flow of a magic method of an object parameter reads is displayed
    Given I have the following code
      """
      /** @psalm-api */
      abstract class Record
      {
          /** @psalm-flow ($value) -> $this->$name */
          abstract public function set(string $name, string $value): void;

          /** @psalm-flow $this->$name -> return */
          abstract public function __get(string $name): string;

          abstract public function __isset(string $name): bool;
      }

      /** @psalm-api */
      abstract class ChildRecord extends Record
      {
      }

      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      abstract class Items implements ArrayAccess
      {
          /** @psalm-flow ($value) -> $this->$name */
          abstract public function set(string $name, string $value): void;

          /** @psalm-flow $this->$offset -> return */
          #[\Override]
          abstract public function offsetGet(mixed $offset): mixed;
      }

      /** @psalm-suppress InvalidReturnType */
      function record(): Record {}

      /** @psalm-suppress InvalidReturnType */
      function child(): ChildRecord {}

      /** @psalm-suppress InvalidReturnType */
      function items(): Items {}

      /** @psalm-suppress InvalidReturnType */
      function unknownName(): string {}

      $record = record();
      $child = child();
      $items = items();
      <write>;
      echo twig()->render('index.html.twig', ['object' => <object>]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ object.0|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | write                                    | object  |
      | $record->set('0', untrusted())           | $record |
      | $record->set(unknownName(), untrusted()) | $record |
      | $child->set('0', untrusted())            | $child  |
      | $record->set('0', untrusted())           | $child  |
      | $record->set(unknownName(), untrusted()) | $child  |
      | $child->set('0', untrusted())            | $record |
      | $child->set(unknownName(), untrusted())  | $record |
      | $items->set('0', untrusted())            | $items  |
      | $items->set(unknownName(), untrusted())  | $items  |

  Scenario Outline: Another property than the one of a numeric name that the flow of a magic method of an object parameter reads is displayed
    Given I have the following code
      """
      /** @psalm-api */
      abstract class Record
      {
          /** @psalm-flow ($value) -> $this->$name */
          abstract public function set(string $name, string $value): void;

          /** @psalm-flow $this->$name -> return */
          abstract public function __get(string $name): string;

          abstract public function __isset(string $name): bool;
      }

      /** @psalm-api */
      abstract class ChildRecord extends Record
      {
      }

      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      abstract class Items implements ArrayAccess
      {
          /** @psalm-flow ($value) -> $this->$name */
          abstract public function set(string $name, string $value): void;

          /** @psalm-flow $this->$offset -> return */
          #[\Override]
          abstract public function offsetGet(mixed $offset): mixed;
      }

      /** @psalm-suppress InvalidReturnType */
      function record(): Record {}

      /** @psalm-suppress InvalidReturnType */
      function child(): ChildRecord {}

      /** @psalm-suppress InvalidReturnType */
      function items(): Items {}

      /** @psalm-suppress InvalidReturnType */
      function unknownName(): string {}

      $record = record();
      $child = child();
      $items = items();
      <write>;
      echo twig()->render('index.html.twig', ['object' => <object>]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ object.0|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | write                              | object  |
      | $record->set('other', untrusted()) | $record |
      | $record->set('1', untrusted())     | $record |
      | $items->set('other', untrusted())  | $items  |

  Scenario Outline: What the __call of an object parameter returns is displayed, other classes having one
    Given I have the following code
      """
      /** @psalm-api */
      final class Caller
      {
          private string $value = '';

          public function set(string $value): void
          {
              $this->value = $value;
          }

          public function __call(string $name, array $arguments): string
          {
              return $this->value;
          }
      }

      /** @psalm-api */
      final class OtherCaller
      {
          public function __call(string $name, array $arguments): string
          {
              return 'literal';
          }
      }

      $caller = new Caller();
      $caller->set(untrusted());
      echo twig()->render('index.html.twig', ['caller' => $caller]);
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
      | expression              |
      | caller.anythingAtAll()  |
      | caller.anythingAtAll    |

  Scenario: A method of an object parameter doesn't give what its __call returns
    Given I have the following code
      """
      /** @psalm-api */
      final class Caller
      {
          private string $value = '';

          public function set(string $value): void
          {
              $this->value = $value;
          }

          public function getName(): string
          {
              return 'literal';
          }

          public function __call(string $name, array $arguments): string
          {
              return $this->value;
          }
      }

      $caller = new Caller();
      $caller->set(untrusted());
      echo twig()->render('index.html.twig', ['caller' => $caller]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ caller.name|raw }} {{ caller.name()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What the offsetGet of an object parameter returns is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      final class Items implements ArrayAccess
      {
          private string $value = '';

          #[\Override]
          public function offsetExists(mixed $offset): bool
          {
              return true;
          }

          #[\Override]
          public function offsetGet(mixed $offset): mixed
          {
              return $this->value;
          }

          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void
          {
              $this->value = $value;
          }

          #[\Override]
          public function offsetUnset(mixed $offset): void
          {
          }

          public function set(string $value): void
          {
              $this->value = $value;
          }
      }

      $items = new Items();
      $items->set(untrusted());
      echo twig()->render('index.html.twig', ['items' => $items]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ items.extra|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of what the __get of an object parameter returns is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
      }

      /** @psalm-api */
      final class Bag
      {
          public function __get(string $name): User
          {
              return new User();
          }

          public function __isset(string $name): bool
          {
              return true;
          }
      }

      $user = new User();
      $user->name = untrusted();
      echo twig()->render('index.html.twig', ['bag' => new Bag()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ bag.user.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: What an attribute provider gives is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
      }

      /** @psalm-api */
      final class Doc
      {
          private string $body = '';

          public function set(string $body): void
          {
              $this->body = $body;
          }

          public function get_title(): string
          {
              return $this->body;
          }

          public function get_user(): User
          {
              return new User();
          }
      }

      $doc = new Doc();
      $doc->set(untrusted());
      $user = new User();
      $user->name = untrusted();
      echo twig()->render('index.html.twig', ['doc' => $doc]);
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
      | expression    |
      | doc.title     |
      | doc.user.name |

  Scenario: An attribute the attribute provider gives nothing for is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class Doc
      {
          private string $body = '';

          public function set(string $body): void
          {
              $this->body = $body;
          }

          public function get_title(): string
          {
              return $this->body;
          }
      }

      $doc = new Doc();
      $doc->set(untrusted());
      echo twig()->render('index.html.twig', ['doc' => $doc]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ doc.other|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors
