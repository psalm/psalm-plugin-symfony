@symfony-common
Feature: Twig objects of unknown and known classes
  An object whose class the analysis can't tell does not inherit taints from unrelated classes, while known classes
  (including intersections, large unions, generics, conditional types, and native static) are resolved precisely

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

  Scenario Outline: An object of an unknown class does not inherit a tainted property from another class
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => <value>, 'holder' => new Holder()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1><template></h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | value                                    | template                                                |
      | unknown()                                | {{ value.name\|raw }}                                   |
      | anObject()                               | {{ value.name\|raw }}                                   |
      | undeclared()                             | {{ value.name\|raw }}                                   |
      | rand(0, 1) === 1 ? unknown() : 'literal' | {{ value.name\|raw }}                                   |
      | unknown()                                | {% for item in value %}{{ item.name\|raw }}{% endfor %} |
      | unknown()                                | {{ holder.unknown.name\|raw }}                          |
      | unknown()                                | {{ holder.object.name\|raw }}                           |
      | unknown()                                | {{ holder.undeclared.name\|raw }}                       |
      | unknown()                                | {{ value.anything.name\|raw }}                          |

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

  Scenario Outline: A tainted property of one of many known classes is displayed with only the raw filter
    Given I have the following code
      """
      final class Page1 { public string $name = 'literal'; }
      final class Page2 { public string $name = 'literal'; }
      final class Page3 { public string $name = 'literal'; }
      final class Page4 { public string $name = 'literal'; }
      final class Page5 { public string $name = 'literal'; }
      final class Page6 { public string $name = 'literal'; }
      final class Page7 { public string $name = 'literal'; }
      final class Page8 { public string $name = 'literal'; }
      final class Page9 { public string $name = 'literal'; }
      final class Page10 { public string $name = 'literal'; }
      final class Page11 { public string $name = 'literal'; }
      final class Page12 { public string $name = 'literal'; }
      final class Page13 { public string $name = 'literal'; }
      final class Page14 { public string $name = 'literal'; }
      final class Page15 { public string $name = 'literal'; }
      final class Page16 { public string $name = 'literal'; }
      final class Page17 { public string $name = 'literal'; }
      final class Page18 { public string $name = 'literal'; }
      final class Page19 { public string $name = 'literal'; }
      final class Page20 { public string $name = 'literal'; }

      /** @psalm-api */
      final class Pages
      {
          /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8 */
          public object $eight;
          /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8|Page9 */
          public object $nine;
          /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8|Page9|Page10|Page11|Page12|Page13|Page14|Page15|Page16|Page17|Page18|Page19|Page20 */
          public object $twenty;
          public Page1 $first;

          public function __construct()
          {
              $this->eight = $this->nine = $this->twenty = $this->first = new Page1();
          }
      }

      $page = new Page8();
      $page->name = untrusted();
      echo twig()->render('index.html.twig', ['pages' => new Pages(), 'first' => new Page1()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <object>.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | object       |
      | pages.eight  |
      | pages.nine   |
      | pages.twenty |

  Scenario Outline: A property of many known classes is not that of another class
    Given I have the following code
      """
      final class Page1 { public string $name = 'literal'; }
      final class Page2 { public string $name = 'literal'; }
      final class Page3 { public string $name = 'literal'; }
      final class Page4 { public string $name = 'literal'; }
      final class Page5 { public string $name = 'literal'; }
      final class Page6 { public string $name = 'literal'; }
      final class Page7 { public string $name = 'literal'; }
      final class Page8 { public string $name = 'literal'; }
      final class Page9 { public string $name = 'literal'; }
      final class Page10 { public string $name = 'literal'; }
      final class Page11 { public string $name = 'literal'; }
      final class Page12 { public string $name = 'literal'; }
      final class Page13 { public string $name = 'literal'; }
      final class Page14 { public string $name = 'literal'; }
      final class Page15 { public string $name = 'literal'; }
      final class Page16 { public string $name = 'literal'; }
      final class Page17 { public string $name = 'literal'; }
      final class Page18 { public string $name = 'literal'; }
      final class Page19 { public string $name = 'literal'; }
      final class Page20 { public string $name = 'literal'; }

      /** @psalm-api */
      final class Pages
      {
          /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8 */
          public object $eight;
          /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8|Page9 */
          public object $nine;
          /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8|Page9|Page10|Page11|Page12|Page13|Page14|Page15|Page16|Page17|Page18|Page19|Page20 */
          public object $twenty;
          public Page1 $first;

          public function __construct()
          {
              $this->eight = $this->nine = $this->twenty = $this->first = new Page1();
          }
      }

      $page = new Page8();
      $page->name = 'literal';
      echo twig()->render('index.html.twig', ['pages' => new Pages(), 'first' => new Page1()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <object>.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | object       |
      | pages.eight  |
      | pages.nine   |
      | pages.twenty |
      | pages.first  |

  Scenario Outline: A tainted property of a variable of one of many known classes is displayed with only the raw filter
    Given I have the following code
      """
      final class Page1 { public string $name = 'literal'; }
      final class Page2 { public string $name = 'literal'; }
      final class Page3 { public string $name = 'literal'; }
      final class Page4 { public string $name = 'literal'; }
      final class Page5 { public string $name = 'literal'; }
      final class Page6 { public string $name = 'literal'; }
      final class Page7 { public string $name = 'literal'; }
      final class Page8 { public string $name = 'literal'; }
      final class Page9 { public string $name = 'literal'; }
      final class Page10 { public string $name = 'literal'; }
      final class Page11 { public string $name = 'literal'; }
      final class Page12 { public string $name = 'literal'; }
      final class Page13 { public string $name = 'literal'; }
      final class Page14 { public string $name = 'literal'; }
      final class Page15 { public string $name = 'literal'; }
      final class Page16 { public string $name = 'literal'; }
      final class Page17 { public string $name = 'literal'; }
      final class Page18 { public string $name = 'literal'; }
      final class Page19 { public string $name = 'literal'; }
      final class Page20 { public string $name = 'literal'; }

      /** @param <type> $page */
      function show(object $page): void
      {
          echo twig()->render('index.html.twig', ['page' => $page]);
      }

      $page = new Page8();
      $page->name = untrusted();
      show($page);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ page.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | type                                                                                                                                                  |
      | Page1\|Page2\|Page3\|Page4\|Page5\|Page6\|Page7\|Page8                                                                                                |
      | Page1\|Page2\|Page3\|Page4\|Page5\|Page6\|Page7\|Page8\|Page9                                                                                         |
      | Page1\|Page2\|Page3\|Page4\|Page5\|Page6\|Page7\|Page8\|Page9\|Page10\|Page11\|Page12\|Page13\|Page14\|Page15\|Page16\|Page17\|Page18\|Page19\|Page20 |

  Scenario Outline: A property of a variable of many known classes is not that of another class
    Given I have the following code
      """
      final class Page1 { public string $name = 'literal'; }
      final class Page2 { public string $name = 'literal'; }
      final class Page3 { public string $name = 'literal'; }
      final class Page4 { public string $name = 'literal'; }
      final class Page5 { public string $name = 'literal'; }
      final class Page6 { public string $name = 'literal'; }
      final class Page7 { public string $name = 'literal'; }
      final class Page8 { public string $name = 'literal'; }
      final class Page9 { public string $name = 'literal'; }
      final class Page10 { public string $name = 'literal'; }
      final class Page11 { public string $name = 'literal'; }
      final class Page12 { public string $name = 'literal'; }
      final class Page13 { public string $name = 'literal'; }
      final class Page14 { public string $name = 'literal'; }
      final class Page15 { public string $name = 'literal'; }
      final class Page16 { public string $name = 'literal'; }
      final class Page17 { public string $name = 'literal'; }
      final class Page18 { public string $name = 'literal'; }
      final class Page19 { public string $name = 'literal'; }
      final class Page20 { public string $name = 'literal'; }

      /** @param <type> $page */
      function show(object $page): void
      {
          echo twig()->render('index.html.twig', ['page' => $page]);
      }

      $page = new Page8();
      $page->name = 'literal';
      show($page);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ page.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | type                                                                                                                                                  |
      | Page1\|Page2\|Page3\|Page4\|Page5\|Page6\|Page7\|Page8                                                                                                |
      | Page1\|Page2\|Page3\|Page4\|Page5\|Page6\|Page7\|Page8\|Page9                                                                                         |
      | Page1\|Page2\|Page3\|Page4\|Page5\|Page6\|Page7\|Page8\|Page9\|Page10\|Page11\|Page12\|Page13\|Page14\|Page15\|Page16\|Page17\|Page18\|Page19\|Page20 |

  Scenario Outline: What a generic object returns is an object of its type argument
    Given I have the following code
      """
      /** @psalm-api */
      final class Page
      {
          public string $name = 'literal';
      }

      /**
       * @psalm-api
       * @template T of object
       */
      class Repository
      {
          /** @param T $object */
          public function __construct(private object $object)
          {
          }

          /** @return T */
          public function one(): object
          {
              return $this->object;
          }

          /** @return list<T> */
          public function all(): array
          {
              return [$this->object];
          }

          /** @return Repository<T> */
          public function again(): self
          {
              return $this;
          }

          /** @return ($name is null ? Page : T) */
          public function find(?string $name = null): object
          {
              return null === $name ? new Page() : $this->object;
          }

          /** @return iterable<string> */
          public function names(): iterable
          {
              return ['literal'];
          }
      }

      /**
       * @psalm-api
       * @extends Repository<User>
       */
      final class ChildRepository extends Repository
      {
      }

      /** @psalm-api */
      final class Repositories
      {
          /** @var Repository<User> */
          public Repository $generic;
          public ChildRepository $child;

          public function __construct()
          {
              $this->generic = new Repository(new User());
              $this->child = new ChildRepository(new User());
          }
      }

      echo twig()->render('index.html.twig', ['repository' => <repository>, 'repositories' => new Repositories()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1><template></h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | repository                      | template                                                         |
      | new Repository(new User())      | {{ repository.one.name\|raw }}                                   |
      | new ChildRepository(new User()) | {{ repository.one.name\|raw }}                                   |
      | new Repository(new User())      | {{ repository.find.name\|raw }}                                  |
      | new Repository(new User())      | {% for item in repository.all %}{{ item.name\|raw }}{% endfor %} |
      | new Repository(new User())      | {{ repository.again.one.name\|raw }}                             |
      | new Repository(new User())      | {{ repositories.generic.one.name\|raw }}                         |
      | new Repository(new User())      | {{ repositories.child.one.name\|raw }}                           |

  Scenario Outline: What a generic object returns is not an object of another class than its type argument
    Given I have the following code
      """
      /** @psalm-api */
      final class Page
      {
          public string $name = 'literal';
      }

      /**
       * @psalm-api
       * @template T of object
       */
      class Repository
      {
          /** @param T $object */
          public function __construct(private object $object)
          {
          }

          /** @return T */
          public function one(): object
          {
              return $this->object;
          }

          /** @return list<T> */
          public function all(): array
          {
              return [$this->object];
          }

          /** @return Repository<T> */
          public function again(): self
          {
              return $this;
          }

          /** @return ($name is null ? Page : T) */
          public function find(?string $name = null): object
          {
              return null === $name ? new Page() : $this->object;
          }

          /** @return iterable<string> */
          public function names(): iterable
          {
              return ['literal'];
          }
      }

      /**
       * @psalm-api
       * @extends Repository<Page>
       */
      final class ChildRepository extends Repository
      {
      }

      /** @psalm-api */
      final class Repositories
      {
          /** @var Repository<Page> */
          public Repository $generic;
          public ChildRepository $child;

          public function __construct()
          {
              $this->generic = new Repository(new Page());
              $this->child = new ChildRepository(new Page());
          }
      }

      echo twig()->render('index.html.twig', ['repository' => <repository>, 'repositories' => new Repositories()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1><template></h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | repository                      | template                                                           |
      | new Repository(new Page())      | {{ repository.one.name\|raw }}                                     |
      | new ChildRepository(new Page()) | {{ repository.one.name\|raw }}                                     |
      | new Repository(new Page())      | {{ repository.find.name\|raw }}                                    |
      | new Repository(new Page())      | {% for item in repository.all %}{{ item.name\|raw }}{% endfor %}   |
      | new Repository(new Page())      | {{ repository.again.one.name\|raw }}                               |
      | new Repository(new Page())      | {{ repositories.generic.one.name\|raw }}                           |
      | new Repository(new Page())      | {{ repositories.child.one.name\|raw }}                             |
      | new Repository(new Page())      | {{ repository.names.name\|raw }}                                   |
      | new Repository(new Page())      | {% for item in repository.names %}{{ item.name\|raw }}{% endfor %} |

  Scenario: A class an intersection is of is not that of another class
    Given I have the following code
      """
      /** @psalm-api */
      class Page
      {
          public string $name = 'literal';
      }

      /**
       * @template T of object
       * @param Page&T $page
       */
      function show(Page $page): void
      {
          echo twig()->render('index.html.twig', ['page' => $page]);
      }

      show(new Page());
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ page.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Twig calls inherited offsetGet when a subclass implements ArrayAccess
    Given I have the following code
      """
      /** @psalm-api */
      class BaseStore
      {
          private string $value = '';
          public function set(string $value): void { $this->value = $value; }
          public function offsetExists(mixed $offset): bool { return true; }
          public function offsetGet(mixed $offset): string { return $this->value; }
          public function offsetSet(mixed $offset, mixed $value): void {}
          public function offsetUnset(mixed $offset): void {}
      }
      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      final class ArrayStore extends BaseStore implements ArrayAccess {}

      function renderStore(BaseStore $store): void
      {
          echo twig()->render('index.html.twig', ['value' => $store]);
      }

      $store = new ArrayStore();
      $store->set(untrusted());
      renderStore($store);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ value.other|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A native static return type resolves to the subclass
    Given I have the following code
      """
      /** @psalm-api */
      class BaseNode
      {
          public function selfNode(): static { return $this; }
      }
      /** @psalm-api */
      final class LeafNode extends BaseNode
      {
          public string $title = '';
      }

      $leaf = new LeafNode();
      $leaf->title = untrusted();
      echo twig()->render('index.html.twig', ['leaf' => $leaf]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ leaf.selfNode.title|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an item of an intersection with Traversable is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-suppress InvalidReturnType
       * @return Countable&Traversable<int, User>
       */
      function users(): Countable {}

      echo twig()->render('index.html.twig', ['items' => users()]);
      """
    And I have the following "index.html.twig" template
      """
      {% for item in items %}<h1>{{ item.name|raw }}</h1>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an item of a Traversable wrapping its type parameter is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @template T
       */
      final class ItemBox
      {
          /** @param T $item */
          public function __construct(public mixed $item) {}
      }
      /**
       * @psalm-api
       * @template T
       * @implements IteratorAggregate<int, ItemBox<T>>
       */
      final class BoxList implements IteratorAggregate
      {
          /** @param list<ItemBox<T>> $boxes */
          public function __construct(private array $boxes) {}
          /** @return Traversable<int, ItemBox<T>> */
          #[\Override]
          public function getIterator(): Traversable { return new ArrayIterator($this->boxes); }
      }

      echo twig()->render('index.html.twig', ['boxes' => new BoxList([new ItemBox($user)])]);
      """
    And I have the following "index.html.twig" template
      """
      {% for box in boxes %}<h1>{{ box.item.name|raw }}</h1>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: An item of a Traversable wrapping its type parameter is not of another class
    Given I have the following code
      """
      /**
       * @psalm-api
       * @template T
       */
      final class ItemBox
      {
          /** @param T $item */
          public function __construct(public mixed $item) {}
      }
      /**
       * @psalm-api
       * @template T
       * @implements IteratorAggregate<int, ItemBox<T>>
       */
      final class BoxList implements IteratorAggregate
      {
          /** @param list<ItemBox<T>> $boxes */
          public function __construct(private array $boxes) {}
          /** @return Traversable<int, ItemBox<T>> */
          #[\Override]
          public function getIterator(): Traversable { return new ArrayIterator($this->boxes); }
      }

      echo twig()->render('index.html.twig', ['boxes' => new BoxList([new ItemBox(new Holder())])]);
      """
    And I have the following "index.html.twig" template
      """
      {% for box in boxes %}<h1>{{ box.item.name|raw }}</h1>{% endfor %}
      """
    When I run Psalm with taint analysis
    And I see no errors
