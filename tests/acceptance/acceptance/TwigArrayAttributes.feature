@symfony-common
Feature: Twig objects held by arrays
  The key of an array gives the objects the type of the array declares for it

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

      /** @return array<string, User> */
      function users(): array { return ['admin' => new User()]; }
      /** @return array */
      function unshaped() { return ['admin' => new User()]; }

      /** @psalm-api */
      final class Group
      {
          /** @var array{admin: User, title: string} */
          public array $shape;
          /** @var array<string, User> */
          public array $users = [];

          public function __construct(User $user)
          {
              $this->shape = ['admin' => $user, 'title' => ''];
          }
      }

      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      final class Items implements ArrayAccess
      {
          private string $value = '';
          public function set(string $value): void { $this->value = $value; }
          #[\Override]
          public function offsetExists(mixed $offset): bool { return true; }
          #[\Override]
          public function offsetGet(mixed $offset): mixed { return $this->value; }
          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void {}
          #[\Override]
          public function offsetUnset(mixed $offset): void {}
      }
      """

  Scenario Outline: A tainted property of an object held by a key of an array parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['data' => <data>]);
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
      | data                              | expression                    |
      | ['admin' => $user, 'title' => ''] | data.admin.name               |
      | ['admin' => $user, 'title' => ''] | data['admin'].name            |
      | ['admin' => $user, 'title' => ''] | attribute(data, 'admin').name |
      | ['admin' => $user, 'title' => ''] | data['ad' ~ 'min'].name       |
      | [$user]                           | data.0.name                   |
      | [$user]                           | data[0].name                  |
      | users()                           | data.admin.name               |
      | unshaped()                        | data.admin.name               |
      | ['a' => ['b' => $user]]           | data.a.b.name                 |

  Scenario: A tainted property of an object held by a key of an array parameter is displayed with autoescaping on
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['data' => ['admin' => $user]]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ data.admin.name }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Another property of an object held by a key of an array parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['data' => ['admin' => $user]]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ data.admin.id|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Another key of an array parameter doesn't hold the object
    Given I have the following code
      """
      /** @psalm-api */
      final class Title { public string $name = ''; }
      echo twig()->render('index.html.twig', ['data' => ['admin' => $user, 'title' => new Title()]]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ data.title.name|raw }}</h1>
      {{ data.missing.name|raw }}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario Outline: A tainted property of an object held by a key of an array of an object parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['group' => new Group($user)]);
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
      | expression                |
      | group.shape.admin.name    |
      | group.shape['admin'].name |
      | group.users.admin.name    |

  Scenario: A tainted property of an object held by a key of the items of a parameter is displayed in a loop with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['rows' => [['admin' => $user]]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for row in rows %}<p>{{ row.admin.name|raw }}</p>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: A tainted property of the objects of a list held by a key of an array parameter is displayed in a loop with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['data' => ['users' => [$user]]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for item in <expression> %}<p>{{ item.name|raw }}</p>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | expression    |
      | data.users    |
      | data['users'] |

  Scenario Outline: A tainted property of an object held by a key of an array parameter, set to a variable or included, is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['data' => ['admin' => $user]]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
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

    Examples:
      | template                                                     |
      | {% set given = data.admin %}{{ given.name\|raw }}            |
      | {% set given = data['admin'] %}{{ given.name\|raw }}         |
      | {% include 'part.html.twig' with {given: data.admin} only %} |

  Scenario Outline: A tainted property of an object an array holds is displayed with only the raw filter, whatever the type and the key
    Given I have the following code
      """
      /** @psalm-api */
      final class C1 { public string $name = ''; }
      /** @psalm-api */
      final class C2 { public string $name = ''; }
      /** @psalm-api */
      final class C3 { public string $name = ''; }
      /** @psalm-api */
      final class C4 { public string $name = ''; }
      /** @psalm-api */
      final class C5 { public string $name = ''; }
      /** @psalm-api */
      final class C6 { public string $name = ''; }
      /** @psalm-api */
      final class C7 { public string $name = ''; }
      /** @psalm-api */
      final class C8 { public string $name = ''; }
      /** @psalm-api */
      final class C9 { public string $name = ''; }
      /** @psalm-api */
      final class Title { public string $name = ''; }
      /**
       * @template T of object
       * @psalm-api
       * @implements ArrayAccess<int, T>
       */
      final class Bag implements ArrayAccess
      {
          /** @var T */
          public object $first;
          /** @param T $item */
          public function __construct(object $item) { $this->first = $item; }
          /** @return array{item: T} */
          public function shape(): array { return ['item' => $this->first]; }
          /** @return ($list is true ? array{a: T} : array{b: T}) */
          public function either(bool $list): array { return $list ? ['a' => $this->first] : ['b' => $this->first]; }
          #[\Override]
          public function offsetExists(mixed $offset): bool { return true; }
          /** @return T */
          #[\Override]
          public function offsetGet(mixed $offset): object { return $this->first; }
          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void {}
          #[\Override]
          public function offsetUnset(mixed $offset): void {}
      }
      /** @psalm-api */
      class Node
      {
          public string $name = '';
          /** @return array{self: static} */
          public function shape(): array { return ['self' => $this]; }
      }
      /** @psalm-api */
      final class Leaf extends Node { public string $title = ''; }
      $leaf = new Leaf();
      $leaf->title = untrusted();
      /** @psalm-suppress InvalidReturnType */
      function oneOf(): C1|C2|C3|C4|C5|C6|C7|C8|C9 {}
      /** @psalm-suppress InvalidReturnType */
      function oneOfAll(): C1|C2|C3|C4|C5|C6|C7|C8|C9|User {}
      echo twig()->render('index.html.twig', ['data' => <data>]);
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
      | data                   | expression            |
      | ['item' => oneOfAll()] | data.item.name        |
      | new Bag($user)         | data[0].name          |
      | new Bag($user)         | data.first.name       |
      | new Bag($user)         | data.shape.item.name  |
      | new Bag($user)         | data.either.a.name    |
      | new Bag($user)         | data.either.b.name    |
      | $leaf                  | data.shape.self.title |
      | ['t[]' => $user]       | data['t[]'].name      |
      | ['a.b' => $user]       | data['a.b'].name      |
      | ['a#b' => $user]       | data['a#b'].name      |

  Scenario Outline: A property of an object an array holds is not that of another class
    Given I have the following code
      """
      /** @psalm-api */
      final class C1 { public string $name = ''; }
      /** @psalm-api */
      final class C2 { public string $name = ''; }
      /** @psalm-api */
      final class C3 { public string $name = ''; }
      /** @psalm-api */
      final class C4 { public string $name = ''; }
      /** @psalm-api */
      final class C5 { public string $name = ''; }
      /** @psalm-api */
      final class C6 { public string $name = ''; }
      /** @psalm-api */
      final class C7 { public string $name = ''; }
      /** @psalm-api */
      final class C8 { public string $name = ''; }
      /** @psalm-api */
      final class C9 { public string $name = ''; }
      /** @psalm-api */
      final class Title { public string $name = ''; }
      /**
       * @template T of object
       * @psalm-api
       * @implements ArrayAccess<int, T>
       */
      final class Bag implements ArrayAccess
      {
          /** @var T */
          public object $first;
          /** @param T $item */
          public function __construct(object $item) { $this->first = $item; }
          /** @return array{item: T} */
          public function shape(): array { return ['item' => $this->first]; }
          /** @return ($list is true ? array{a: T} : array{b: T}) */
          public function either(bool $list): array { return $list ? ['a' => $this->first] : ['b' => $this->first]; }
          #[\Override]
          public function offsetExists(mixed $offset): bool { return true; }
          /** @return T */
          #[\Override]
          public function offsetGet(mixed $offset): object { return $this->first; }
          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void {}
          #[\Override]
          public function offsetUnset(mixed $offset): void {}
      }
      /** @psalm-api */
      class Node
      {
          public string $name = '';
          /** @return array{self: static} */
          public function shape(): array { return ['self' => $this]; }
      }
      /** @psalm-api */
      final class Leaf extends Node { public string $title = ''; }
      $leaf = new Leaf();
      $leaf->title = untrusted();
      /** @psalm-suppress InvalidReturnType */
      function oneOf(): C1|C2|C3|C4|C5|C6|C7|C8|C9 {}
      /** @psalm-suppress InvalidReturnType */
      function oneOfAll(): C1|C2|C3|C4|C5|C6|C7|C8|C9|User {}
      echo twig()->render('index.html.twig', ['data' => <data>]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ <expression>|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | data                                   | expression           |
      | ['item' => oneOf()]                    | data.item.name       |
      | new Bag(new Title())                   | data[0].name         |
      | new Bag(new Title())                   | data.first.name      |
      | new Bag(new Title())                   | data.shape.item.name |
      | new Bag(new Title())                   | data.either.a.name   |
      | new Node()                             | data.shape.self.name |
      | ['t' => $user, 't[]' => new Title()]   | data['t[]'].name     |
      | ['t' => [$user], 't[]' => new Title()] | data['t[]'].name     |

  Scenario Outline: A tainted property of an argument a macro has no parameter for is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class C1 { public string $name = ''; }
      /** @psalm-api */
      final class C2 { public string $name = ''; }
      /** @psalm-api */
      final class C3 { public string $name = ''; }
      /** @psalm-api */
      final class C4 { public string $name = ''; }
      /** @psalm-api */
      final class C5 { public string $name = ''; }
      /** @psalm-api */
      final class C6 { public string $name = ''; }
      /** @psalm-api */
      final class C7 { public string $name = ''; }
      /** @psalm-api */
      final class C8 { public string $name = ''; }
      /** @psalm-api */
      final class C9 { public string $name = ''; }
      /** @psalm-api */
      final class Title { public string $name = ''; }
      /**
       * @template T of object
       * @psalm-api
       * @implements ArrayAccess<int, T>
       */
      final class Bag implements ArrayAccess
      {
          /** @var T */
          public object $first;
          /** @param T $item */
          public function __construct(object $item) { $this->first = $item; }
          /** @return array{item: T} */
          public function shape(): array { return ['item' => $this->first]; }
          /** @return ($list is true ? array{a: T} : array{b: T}) */
          public function either(bool $list): array { return $list ? ['a' => $this->first] : ['b' => $this->first]; }
          #[\Override]
          public function offsetExists(mixed $offset): bool { return true; }
          /** @return T */
          #[\Override]
          public function offsetGet(mixed $offset): object { return $this->first; }
          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void {}
          #[\Override]
          public function offsetUnset(mixed $offset): void {}
      }
      /** @psalm-api */
      class Node
      {
          public string $name = '';
          /** @return array{self: static} */
          public function shape(): array { return ['self' => $this]; }
      }
      /** @psalm-api */
      final class Leaf extends Node { public string $title = ''; }
      $leaf = new Leaf();
      $leaf->title = untrusted();
      /** @psalm-suppress InvalidReturnType */
      function oneOf(): C1|C2|C3|C4|C5|C6|C7|C8|C9 {}
      /** @psalm-suppress InvalidReturnType */
      function oneOfAll(): C1|C2|C3|C4|C5|C6|C7|C8|C9|User {}
      echo twig()->render('index.html.twig', ['user' => $user, 'title' => new Title()]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(first) %}{{ <expression>|raw }}{% endmacro %}{{ _self.show(<data>) }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | data               | expression          |
      | title, user        | varargs[0].name     |
      | title, title, user | varargs[1].name     |
      | title, title, user | varargs[first].name |
      | title, extra=user  | varargs.extra.name  |
      | ...[title, user]   | varargs[0].name     |
      | user, title        | first.name          |

  Scenario Outline: The arguments a macro has no parameter for are not its other arguments
    Given I have the following code
      """
      /** @psalm-api */
      final class C1 { public string $name = ''; }
      /** @psalm-api */
      final class C2 { public string $name = ''; }
      /** @psalm-api */
      final class C3 { public string $name = ''; }
      /** @psalm-api */
      final class C4 { public string $name = ''; }
      /** @psalm-api */
      final class C5 { public string $name = ''; }
      /** @psalm-api */
      final class C6 { public string $name = ''; }
      /** @psalm-api */
      final class C7 { public string $name = ''; }
      /** @psalm-api */
      final class C8 { public string $name = ''; }
      /** @psalm-api */
      final class C9 { public string $name = ''; }
      /** @psalm-api */
      final class Title { public string $name = ''; }
      /**
       * @template T of object
       * @psalm-api
       * @implements ArrayAccess<int, T>
       */
      final class Bag implements ArrayAccess
      {
          /** @var T */
          public object $first;
          /** @param T $item */
          public function __construct(object $item) { $this->first = $item; }
          /** @return array{item: T} */
          public function shape(): array { return ['item' => $this->first]; }
          /** @return ($list is true ? array{a: T} : array{b: T}) */
          public function either(bool $list): array { return $list ? ['a' => $this->first] : ['b' => $this->first]; }
          #[\Override]
          public function offsetExists(mixed $offset): bool { return true; }
          /** @return T */
          #[\Override]
          public function offsetGet(mixed $offset): object { return $this->first; }
          #[\Override]
          public function offsetSet(mixed $offset, mixed $value): void {}
          #[\Override]
          public function offsetUnset(mixed $offset): void {}
      }
      /** @psalm-api */
      class Node
      {
          public string $name = '';
          /** @return array{self: static} */
          public function shape(): array { return ['self' => $this]; }
      }
      /** @psalm-api */
      final class Leaf extends Node { public string $title = ''; }
      $leaf = new Leaf();
      $leaf->title = untrusted();
      /** @psalm-suppress InvalidReturnType */
      function oneOf(): C1|C2|C3|C4|C5|C6|C7|C8|C9 {}
      /** @psalm-suppress InvalidReturnType */
      function oneOfAll(): C1|C2|C3|C4|C5|C6|C7|C8|C9|User {}
      echo twig()->render('index.html.twig', ['user' => $user, 'title' => new Title()]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(first) %}{{ <expression>|raw }}{% endmacro %}{{ _self.show(<data>) }}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | data                           | expression         |
      | user, title                    | varargs[0].name    |
      | title, title, user             | varargs[0].name    |
      | title, extra=title, other=user | varargs.extra.name |
      | title, user                    | first.name         |

  Scenario: A tainted property of an item of an array argument a macro has no parameter for is displayed in a loop with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['users' => [$user], 'title' => 'safe']);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(first) %}{% for item in varargs[0] %}{{ item.name|raw }}{% endfor %}{% endmacro %}{{ _self.show(title, users) }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors
