@symfony-common
Feature: Chains of attributes of Twig objects
  A chain of attributes gives what the objects of its whole length give, whatever the variables, the includes and the
  macros it goes through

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
      final class Title { public string $name = ''; }

      /** @psalm-api */
      final class A { public B $b; public function __construct(B $b) { $this->b = $b; } }
      /** @psalm-api */
      final class B { public C $c; public function __construct(C $c) { $this->c = $c; } }
      /** @psalm-api */
      final class C { public D $d; public function __construct(D $d) { $this->d = $d; } }
      /** @psalm-api */
      final class D
      {
          public User $user;
          public Title $title;
          public ?D $next = null;
          public function __construct(User $user) { $this->user = $user; $this->title = new Title(); }
      }
      $value = new A(new B(new C(new D($user))));
      """

  Scenario Outline: A tainted property of an object of a long chain of attributes is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => $value]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "part.html.twig" template
      """
      {{ given.name|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | template                                                                                                                                                 |
      | {{ value.b.c.d.user.name\|raw }}                                                                                                                         |
      | {% set given = value.b.c.d.user %}{{ given.name\|raw }}                                                                                                  |
      | {% set given = value.b.c %}{{ given.d.user.name\|raw }}                                                                                                  |
      | {% include 'part.html.twig' with {given: value.b.c.d.user} only %}                                                                                       |
      | {% set given = value.b.c.d.user %}{% include 'part.html.twig' %}                                                                                         |
      | {% macro show(given) %}{{ given.user.name\|raw }}{% endmacro %}{{ _self.show(value.b.c.d) }}                                                             |
      | {% macro show(given) %}{{ _self.name(given.d) }}{% endmacro %}{% macro name(given) %}{{ given.user.name\|raw }}{% endmacro %}{{ _self.show(value.b.c) }} |
      | {{ value.b.c.d.next.next.next.next.next.next.next.user.name\|raw }}                                                                                      |

  Scenario Outline: A property of an object of a long chain of attributes is not that of another class
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => $value]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "part.html.twig" template
      """
      {{ given.name|raw }}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                                                                                                                                                  |
      | {{ value.b.c.d.title.name\|raw }}                                                                                                                         |
      | {% set given = value.b.c.d.title %}{{ given.name\|raw }}                                                                                                  |
      | {% set given = value.b.c %}{{ given.d.title.name\|raw }}                                                                                                  |
      | {% include 'part.html.twig' with {given: value.b.c.d.title} only %}                                                                                       |
      | {% set given = value.b.c.d.title %}{% include 'part.html.twig' %}                                                                                         |
      | {% macro show(given) %}{{ given.title.name\|raw }}{% endmacro %}{{ _self.show(value.b.c.d) }}                                                             |
      | {% macro show(given) %}{{ _self.name(given.d) }}{% endmacro %}{% macro name(given) %}{{ given.title.name\|raw }}{% endmacro %}{{ _self.show(value.b.c) }} |
      | {{ value.b.c.d.next.next.next.next.next.next.next.title.name\|raw }}                                                                                      |

  Scenario Outline: A tainted property of an object of a long chain of attributes is displayed with autoescaping on, or is another one
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => $value]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                       |
      | {{ value.b.c.d.user.name }}    |
      | {{ value.b.c.d.user.id\|raw }} |

  Scenario: A tainted property of the objects of the items of the items of a parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['rows' => [[['item' => $user, 'title' => new Title()]]]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for row in rows %}{% for cell in row %}{{ cell.item.name|raw }}{% endfor %}{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: Another property of the objects of the items of the items of a parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['rows' => [[['item' => $user, 'title' => new Title()]]]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for row in rows %}{% for cell in row %}{{ cell.<attribute>|raw }}{% endfor %}{% endfor %}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | attribute  |
      | item.id    |
      | title.name |

  Scenario Outline: A tainted property of the objects a macro or a template calling itself is given is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => $value]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "tree.html.twig" template
      """
      {{ node.user.name|raw }}{% include 'tree.html.twig' with {node: node.next} only %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | template                                                                                                              |
      | {% macro tree(node) %}{{ node.user.name\|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value.b.c.d) }} |
      | {% include 'tree.html.twig' with {node: value.b.c.d} only %}                                                          |

  Scenario Outline: A property of the objects a macro or a template calling itself is given is not that of another class
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => $value]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "tree.html.twig" template
      """
      {{ node.title.name|raw }}{% include 'tree.html.twig' with {node: node.next} only %}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                                                                                                               |
      | {% macro tree(node) %}{{ node.title.name\|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value.b.c.d) }} |
      | {% include 'tree.html.twig' with {node: value.b.c.d} only %}                                                           |

  Scenario: A macro calling itself with an object of another class each time still displays a tainted property
    Given I have the following code
      """
      /** @psalm-api */
      final class Level1 { public ?Level2 $next = null; }
      /** @psalm-api */
      final class Level2 { public ?Level3 $next = null; }
      /** @psalm-api */
      final class Level3 { public ?Level4 $next = null; }
      /** @psalm-api */
      final class Level4 { public ?Level5 $next = null; }
      /** @psalm-api */
      final class Level5 { public ?Level6 $next = null; }
      /** @psalm-api */
      final class Level6 { public ?Level7 $next = null; }
      /** @psalm-api */
      final class Level7 { public ?Level8 $next = null; }
      /** @psalm-api */
      final class Level8 { public ?Level9 $next = null; }
      /** @psalm-api */
      final class Level9 { public ?Level10 $next = null; }
      /** @psalm-api */
      final class Level10 { public ?Level11 $next = null; }
      /** @psalm-api */
      final class Level11 { public ?Level12 $next = null; }
      /** @psalm-api */
      final class Level12 { public ?User $user = null; public ?Title $title = null; }
      $last = new Level12();
      $last->user = $user;
      echo twig()->render('index.html.twig', ['value' => new Level1()]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro tree(node) %}{{ node.user.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A macro calling itself with an object of another class each time does not display the property of another class
    Given I have the following code
      """
      /** @psalm-api */
      final class Level1 { public ?Level2 $next = null; }
      /** @psalm-api */
      final class Level2 { public ?Level3 $next = null; }
      /** @psalm-api */
      final class Level3 { public ?Level4 $next = null; }
      /** @psalm-api */
      final class Level4 { public ?Level5 $next = null; }
      /** @psalm-api */
      final class Level5 { public ?Level6 $next = null; }
      /** @psalm-api */
      final class Level6 { public ?Level7 $next = null; }
      /** @psalm-api */
      final class Level7 { public ?Level8 $next = null; }
      /** @psalm-api */
      final class Level8 { public ?Level9 $next = null; }
      /** @psalm-api */
      final class Level9 { public ?Level10 $next = null; }
      /** @psalm-api */
      final class Level10 { public ?Level11 $next = null; }
      /** @psalm-api */
      final class Level11 { public ?Level12 $next = null; }
      /** @psalm-api */
      final class Level12 { public ?User $user = null; public ?Title $title = null; }
      $last = new Level12();
      $last->user = $user;
      echo twig()->render('index.html.twig', ['value' => new Level1()]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro tree(node) %}{{ node.title.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario Outline: A macro calling itself with an array of another type each time displays a tainted property below, at and above 8 calls
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => <value>]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro tree(node) %}{{ node.item.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | value                                                                                                                                                 |
      | ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => $user]]]]]]]                                                             |
      | ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => $user]]]]]]]]                                                 |
      | ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => $user]]]]]]]]]                                     |
      | ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => $user]]]]]]]]]]]] |

  Scenario Outline: A macro calling itself with an array of another type each time does not display the property of another class below and at 8 calls
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => <value>]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro tree(node) %}{{ node.item.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | value                                                                                                       |
      | ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => new Title()]]]]]]]             |
      | ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => new Title()]]]]]]]] |

  Scenario: A macro giving itself an array of what it is given displays a tainted property
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro wrap() %}{{ varargs[0][0][0][0][0][0][0][0][0][0][0][0].name|raw }}{{ _self.wrap(varargs) }}{% endmacro %}{{ _self.wrap(user) }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: Templates including each other read the variables of both
    Given I have the following code
      """
      twig()->render('index.html.twig', []);
      echo twig()->render('part.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {{ user.name|raw }}{% include 'part.html.twig' %}
      """
    And I have the following "part.html.twig" template
      """
      {% include 'index.html.twig' %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: The else branch of a loop keeps the outer variable
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => $user, 'items' => ['safe']]);
      """
    And I have the following "index.html.twig" template
      """
      {% set item = user %}{% for item in items %}{{ item }}{% else %}{{ item.name|raw }}{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: The else branch of a loop does not see the loop variable
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['title' => new Title(), 'users' => [$user]]);
      """
    And I have the following "index.html.twig" template
      """
      {% set item = title %}{% for item in users %}{% else %}{{ item.name|raw }}{% endfor %}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: An attribute expression passed as arguments to attribute() is evaluated
    Given I have the following code
      """
      /** @psalm-api */
      final class ArgsHolder
      {
          /** @return list<string> */
          public function getArgs(): array { return [untrusted()]; }
      }
      /** @psalm-api */
      final class Echoer
      {
          public function run(string $value): string { return $value; }
      }

      echo twig()->render('index.html.twig', ['echoer' => new Echoer(), 'holder' => new ArgsHolder()]);
      """
    And I have the following "index.html.twig" template
      """
      {{ attribute(echoer, 'run', holder.args)|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors
