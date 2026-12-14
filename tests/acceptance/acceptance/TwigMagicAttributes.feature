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

  Scenario Outline: What the offsetGet of an ArrayAccess object returns for a key is displayed
    Given I have the following code
      """
      /**
       * @psalm-api
       * @extends ArrayAccess<string, string>
       */
      interface Items extends ArrayAccess
      {
      }

      /** @psalm-api */
      final class UserItems implements Items
      {
          private string $value = '';

          public string $title = '';

          public function set(string $value): void
          {
              $this->value = $value;
              $this->title = $value;
          }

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
          }

          #[\Override]
          public function offsetUnset(mixed $offset): void
          {
          }
      }

      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      final class CleanItems implements ArrayAccess
      {
          #[\Override]
          public function offsetExists(mixed $offset): bool
          {
              return true;
          }

          #[\Override]
          public function offsetGet(mixed $offset): mixed
          {
              return 'literal';
          }

          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void
          {
          }

          #[\Override]
          public function offsetUnset(mixed $offset): void
          {
          }
      }

      /** @psalm-api */
      final class Page
      {
          public string $title = '';

          public function getExtra(): string
          {
              return $this->title;
          }
      }

      $user = new UserItems();
      $user->set(untrusted());
      $page = new Page();
      $page->title = untrusted();

      /** @param <type> $items */
      function show(<class> $items, string $name): void
      {
          echo twig()->render('index.html.twig', ['items' => $items, 'name' => $name]);
      }

      show($user, 'title');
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
      | type                        | class       | expression             |
      | UserItems                   | UserItems   | items['extra']         |
      | UserItems                   | UserItems   | items[name]            |
      | Items                       | Items       | items.extra            |
      | Items                       | Items       | items['extra']         |
      | Items                       | Items       | items[name]            |
      | Items                       | Items       | attribute(items, name) |
      | ArrayAccess<string, string> | ArrayAccess | items.extra            |
      | ArrayAccess<string, string> | ArrayAccess | items['extra']         |
      | ArrayAccess<string, string> | ArrayAccess | items[name]            |
      | ArrayAccess<string, string> | ArrayAccess | attribute(items, name) |

  Scenario Outline: A key of an object gives nothing of another class, nor what the object does not give for a key
    Given I have the following code
      """
      /**
       * @psalm-api
       * @extends ArrayAccess<string, string>
       */
      interface Items extends ArrayAccess
      {
      }

      /** @psalm-api */
      final class UserItems implements Items
      {
          private string $value = '';

          public string $title = '';

          public function set(string $value): void
          {
              $this->value = $value;
              $this->title = $value;
          }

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
          }

          #[\Override]
          public function offsetUnset(mixed $offset): void
          {
          }
      }

      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      final class CleanItems implements ArrayAccess
      {
          #[\Override]
          public function offsetExists(mixed $offset): bool
          {
              return true;
          }

          #[\Override]
          public function offsetGet(mixed $offset): mixed
          {
              return 'literal';
          }

          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void
          {
          }

          #[\Override]
          public function offsetUnset(mixed $offset): void
          {
          }
      }

      /** @psalm-api */
      final class Page
      {
          public string $title = '';

          public function getExtra(): string
          {
              return $this->title;
          }
      }

      $user = new UserItems();
      $user->set(untrusted());
      $page = new Page();
      $page->title = untrusted();

      /** @param <type> $items */
      function show(<type> $items, string $name): void
      {
          echo twig()->render('index.html.twig', ['items' => $items, 'name' => $name]);
      }

      show(<object>, 'title');
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <expression>|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | type       | object           | expression     |
      | CleanItems | new CleanItems() | items['extra'] |
      | CleanItems | new CleanItems() | items[name]    |
      | CleanItems | new CleanItems() | items.extra    |
      | Page       | $page            | items['title'] |
      | Page       | $page            | items['extra'] |
      | Page       | $page            | items[name]    |

  Scenario Outline: The key of an ArrayAccess object can have the characters of a chain of attributes
    Given I have the following code
      """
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
      function items(): Items {}

      $items = items();
      $items->set('<key>', untrusted());
      echo twig()->render('index.html.twig', ['items' => $items]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ items['<key>']|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | key       |
      | tags[]    |
      | user.name |
      | name()    |
      | *         |
      | a#b{}     |

  Scenario Outline: Another key of an ArrayAccess object than the one with the characters of a chain of attributes is displayed
    Given I have the following code
      """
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
      function items(): Items {}

      $items = items();
      $items->set('<key>', untrusted());
      echo twig()->render('index.html.twig', ['items' => $items]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ items['<read>']|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | key    | read |
      | tags[] | tags |
      | name() | name |
      | name   | *    |

  Scenario Outline: Twig does not call the __get of an object without __isset
    Given I have the following code
      """
      /** @psalm-api */
      class Bag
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
      }

      $bag = new Bag();
      $bag->set(untrusted());

      function show(Bag $bag): void
      {
          echo twig()->render('index.html.twig', ['bag' => $bag]);
      }

      show($bag);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <expression>|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | expression              |
      | bag.extra               |
      | attribute(bag, 'extra') |

  Scenario: Twig calls the __get of an object whose class inherits it and declares __isset
    Given I have the following code
      """
      /** @psalm-api */
      class Bag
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
      }

      /** @psalm-api */
      final class ChildBag extends Bag
      {
          public function __isset(string $name): bool
          {
              return true;
          }
      }

      $bag = new ChildBag();
      $bag->set(untrusted());

      function show(Bag $bag): void
      {
          echo twig()->render('index.html.twig', ['bag' => $bag]);
      }

      show($bag);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ bag.extra|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: The magic methods of an object take the name of an attribute only known when rendering
    Given I have the following code
      """
      /** @psalm-api */
      final class Bag
      {
          public function __get(string $name): string
          {
              return 'No ' . $name;
          }

          public function __isset(string $name): bool
          {
              return true;
          }
      }

      /** @psalm-api */
      final class Calls
      {
          /** @param array<array-key, mixed> $arguments */
          public function __call(string $name, array $arguments): string
          {
              return 'No ' . $name;
          }
      }

      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      final class Items implements ArrayAccess
      {
          #[\Override]
          public function offsetExists(mixed $offset): bool
          {
              return true;
          }

          #[\Override]
          public function offsetGet(mixed $offset): mixed
          {
              return 'No ' . $offset;
          }

          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void
          {
          }

          #[\Override]
          public function offsetUnset(mixed $offset): void
          {
          }
      }

      /** @psalm-api */
      final class Holder
      {
          public Bag $bag;

          public function __construct()
          {
              $this->bag = new Bag();
          }
      }

      /** @psalm-api */
      final class Page
      {
          public string $title = 'literal';
      }

      echo twig()->render('index.html.twig', ['object' => new <class>(), 'name' => untrusted()]);
      """
    And I have the following "part.html.twig" template
      """
      {{ attribute(part, name)|raw }}
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(m, n) %}{{ attribute(m, n)|raw }}{% endmacro %}
      <h1><template></h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | class  | template                                               |
      | Bag    | {{ attribute(object, name)\|raw }}                     |
      | Calls  | {{ attribute(object, name)\|raw }}                     |
      | Items  | {{ attribute(object, name)\|raw }}                     |
      | Items  | {{ object[name]\|raw }}                                |
      | Holder | {{ attribute(object.bag, name)\|raw }}                 |
      | Bag    | {% include 'part.html.twig' with {part: object} %}     |
      | Holder | {% include 'part.html.twig' with {part: object.bag} %} |
      | Bag    | {{ _self.show(object, name) }}                         |

  Scenario Outline: The name of an attribute only known when rendering is given to no other object and to no other attribute
    Given I have the following code
      """
      /** @psalm-api */
      final class Bag
      {
          public function __get(string $name): string
          {
              return 'No ' . $name;
          }

          public function __isset(string $name): bool
          {
              return true;
          }
      }

      /** @psalm-api */
      final class Calls
      {
          /** @param array<array-key, mixed> $arguments */
          public function __call(string $name, array $arguments): string
          {
              return 'No ' . $name;
          }
      }

      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      final class Items implements ArrayAccess
      {
          #[\Override]
          public function offsetExists(mixed $offset): bool
          {
              return true;
          }

          #[\Override]
          public function offsetGet(mixed $offset): mixed
          {
              return 'No ' . $offset;
          }

          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void
          {
          }

          #[\Override]
          public function offsetUnset(mixed $offset): void
          {
          }
      }

      /** @psalm-api */
      final class Holder
      {
          public Bag $bag;

          public function __construct()
          {
              $this->bag = new Bag();
          }
      }

      /** @psalm-api */
      final class Page
      {
          public string $title = 'literal';
      }

      echo twig()->render('index.html.twig', ['object' => new <class>(), 'name' => untrusted()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1><template></h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | class | template                                                                                  |
      | Page  | {{ attribute(object, name)\|raw }}                                                        |
      | Bag   | {{ attribute(object, name) }}{{ object.title\|raw }}                                      |
      | Bag   | {{ attribute(object, name) }}{{ attribute(object, 'title')\|raw }}                        |
      | Bag   | {{ attribute(object, name) }}{% for n in ['a', 'b'] %}{{ object.other\|raw }}{% endfor %} |

  Scenario Outline: A method that is not public does not hide the getter of its attribute
    Given I have the following code
      """
      /** @psalm-api */
      final class Page
      {
          private string $value = '';

          public function set(string $value): void
          {
              $this->value = $value;
          }

          public function getTitle(): string
          {
              return $this->title();
          }

          <visibility> function title(): string
          {
              return $this->value;
          }
      }

      $page = new Page();
      $page->set(untrusted());
      echo twig()->render('index.html.twig', ['page' => $page]);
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
      | visibility | expression   |
      | private    | page.title   |
      | protected  | page.title   |
      | private    | page.title() |

  Scenario: A public method hides the getter of its attribute
    Given I have the following code
      """
      /** @psalm-api */
      final class Page
      {
          private string $value = '';

          public function set(string $value): void
          {
              $this->value = $value;
          }

          public function getTitle(): string
          {
              return $this->value;
          }

          public function title(): string
          {
              return 'literal';
          }
      }

      $page = new Page();
      $page->set(untrusted());
      echo twig()->render('index.html.twig', ['page' => $page]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ page.title|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario Outline: A method of an interface with many implementations returns what each of them returns
    Given I have the following code
      """
      interface Twenty { public function title(): string; }
      interface Nine extends Twenty {}
      interface Eight extends Nine {}
      interface Clean { public function title(): string; }
      final class Page1 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page2 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page3 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page4 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page5 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page6 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page7 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page8 implements Eight { #[\Override] public function title(): string { return untrusted(); } }
      final class Page9 implements Nine { #[\Override] public function title(): string { return 'literal'; } }
      final class Page10 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page11 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page12 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page13 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page14 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page15 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page16 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page17 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page18 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page19 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page20 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Other implements Clean { #[\Override] public function title(): string { return 'literal'; } }

      function show(<type> $page): void
      {
          echo twig()->render('index.html.twig', ['page' => $page]);
      }

      show(new <class>());
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ page.title|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | type   | class |
      | Eight  | Page8 |
      | Nine   | Page8 |
      | Twenty | Page8 |

  Scenario Outline: A method of an interface returns nothing of the many implementations of another one
    Given I have the following code
      """
      interface Twenty { public function title(): string; }
      interface Nine extends Twenty {}
      interface Eight extends Nine {}
      interface Clean { public function title(): string; }
      final class Page1 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page2 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page3 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page4 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page5 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page6 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page7 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
      final class Page8 implements Eight { #[\Override] public function title(): string { return untrusted(); } }
      final class Page9 implements Nine { #[\Override] public function title(): string { return 'literal'; } }
      final class Page10 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page11 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page12 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page13 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page14 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page15 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page16 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page17 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page18 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page19 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Page20 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
      final class Other implements Clean { #[\Override] public function title(): string { return 'literal'; } }

      function show(<type> $page): void
      {
          echo twig()->render('index.html.twig', ['page' => $page]);
      }

      show(new <class>());
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ page.title|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | type  | class |
      | Clean | Other |
