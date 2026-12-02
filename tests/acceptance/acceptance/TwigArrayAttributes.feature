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

  Scenario: What the offsetGet of an object parameter returns for a key is displayed with only the raw filter
    Given I have the following code
      """
      $items = new Items();
      $items->set(untrusted());
      echo twig()->render('index.html.twig', ['items' => $items]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ items['extra']|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: The property of a name that the flow of the offsetGet of an object parameter reads is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @implements ArrayAccess<string, string>
       */
      abstract class Record implements ArrayAccess
      {
          /** @psalm-flow ($value) -> $this->$name */
          abstract public function set(string $name, string $value): void;

          /** @psalm-flow $this->$offset -> return */
          #[\Override]
          abstract public function offsetGet(mixed $offset): mixed;
      }

      /** @psalm-api */
      abstract class ChildRecord extends Record
      {
      }

      /** @psalm-suppress InvalidReturnType */
      function record(): Record {}

      /** @psalm-suppress InvalidReturnType */
      function child(): ChildRecord {}

      /** @psalm-suppress InvalidReturnType */
      function unknownName(): string {}

      $record = record();
      $child = child();
      <write>;
      echo twig()->render('index.html.twig', ['object' => <object>]);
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
      | write                                    | object  | expression      |
      | $record->set('title', untrusted())       | $record | object['title'] |
      | $record->set('0', untrusted())           | $record | object[0]       |
      | $record->set('0', untrusted())           | $record | object['0']     |
      | $record->set(unknownName(), untrusted()) | $record | object[0]       |
      | $record->set('0', untrusted())           | $child  | object[0]       |
      | $child->set('0', untrusted())            | $child  | object[0]       |
      | $child->set('0', untrusted())            | $record | object[0]       |
      | $record->set(unknownName(), untrusted()) | $child  | object[0]       |
      | $child->set(unknownName(), untrusted())  | $record | object[0]       |
