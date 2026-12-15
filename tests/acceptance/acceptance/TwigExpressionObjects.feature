@symfony-common
Feature: Twig objects of expressions
  The objects the filters, the functions, the conditions and the arrays of a template give can be of any class, unless
  the analysis can tell where they come from

  Background:
    Given I have the following config
      """
      <?xml version="1.0"?>
      <psalm totallyTyped="true" autoloader="autoload.php">
        <projectFiles>
          <directory name="."/>
          <directory name="templates"/>
          <ignoreFiles allowMissingFiles="true">
            <directory name="../../vendor" />
            <directory name="./cache" />
            <file name="./Library.php" />
          </ignoreFiles>
        </projectFiles>
        <fileExtensions>
           <extension name=".php" />
           <extension name=".twig" checker="../../src/Twig/TemplateFileAnalyzer.php" scanner="../../src/Twig/TemplateFileScanner.php"/>
        </fileExtensions>
        <plugins>
          <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
            <containerXml>container.xml</containerXml>
          </pluginClass>
        </plugins>
      </psalm>
      """
    And I have the following code in "container.xml"
      """
      <?xml version="1.0" encoding="utf-8"?>
      <container xmlns="http://symfony.com/schema/dic/services">
        <services>
          <service id="twig" class="Twig\Environment" public="true">
            <call method="addExtension"><argument type="service" id="app.twig_extension"/></call>
          </service>
          <service id="app.twig_extension" class="TwigExtension"/>
        </services>
      </container>
      """
    And I have the following code in "autoload.php"
      """
      <?php

      if (is_file(__DIR__.'/TwigExtension.php')) {
          require_once __DIR__.'/TwigExtension.php';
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

      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = untrusted();
      """

  Scenario Outline: A tainted property of an object of what an expression of the template gives is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ given.name|raw }}</h1>
      """
    And I have the following "block.html.twig" template
      """
      {% block body %}{% endblock %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | template                                                                                    |
      | {% set d = {}\|merge({o: user}) %}{{ d.o.name\|raw }}                                       |
      | {% set d = {o: user} %}{{ d.o.name\|raw }}                                                  |
      | {{ {o: user}.o.name\|raw }}                                                                 |
      | {{ (users\|first).name\|raw }}                                                              |
      | {% set u = users\|last %}{{ u.name\|raw }}                                                  |
      | {{ (users\|reverse)[0].name\|raw }}                                                         |
      | {% for u in users\|slice(0, 1) %}{{ u.name\|raw }}{% endfor %}                              |
      | {% for u in users\|merge([]) %}{{ u.name\|raw }}{% endfor %}                                |
      | {% for u in users\|sort %}{{ u.name\|raw }}{% endfor %}                                     |
      | {% for row in users\|batch(2) %}{% for u in row %}{{ u.name\|raw }}{% endfor %}{% endfor %} |
      | {{ max(users).name\|raw }}                                                                  |
      | {{ (users ? user : null).name\|raw }}                                                       |
      | {{ (missing ?? user).name\|raw }}                                                           |
      | {{ (user ?: title).name\|raw }}                                                             |
      | {{ (missing\|default(user)).name\|raw }}                                                    |
      | {% set u = users ? user : null %}{{ u.name\|raw }}                                          |
      | {{ _context.user.name\|raw }}                                                               |
      | {% include 'part.html.twig' with data only %}                                               |
      | {% include 'part.html.twig' with data\|merge({other: 1}) only %}                            |
      | {% include 'part.html.twig' with {(title): user} only %}                                    |
      | {% include 'part.html.twig' with {given: users\|first} only %}                              |
      | {% macro show(given) %}{{ given.name\|raw }}{% endmacro %}{{ _self.show(users\|first) }}    |

  Scenario Outline: A property of what an expression of the template gives is not tainted
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ given.name|raw }}</h1>
      """
    And I have the following "block.html.twig" template
      """
      {% block body %}{% endblock %}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                                              |
      | {{ (users\|first).name }}                             |
      | {{ (users\|first).id\|raw }}                          |
      | {% set d = {}\|merge({o: user}) %}{{ d.o.id\|raw }}   |
      | {{ (users ? user : null).id\|raw }}                   |
      | {% set u = title\|upper %}{{ u.name\|raw }}           |
      | {% set u = title ~ 'a' %}{{ u.name\|raw }}            |
      | {% set d = {o: 1, p: title ~ 2} %}{{ d.o.name\|raw }} |
      | {% for i in 1..3 %}{{ i.name\|raw }}{% endfor %}      |
      | {% set u = users\|length %}{{ u.name\|raw }}          |

  Scenario Outline: An attribute of what an expression of the template gives is not that of another class
    Given I have the following code
      """
      /** @psalm-api */
      final class Title { public string $name = ''; public ?User $owner = null; }
      $clean = new Title();
      $clean->owner = $user;
      echo twig()->render('index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ given.name|raw }}</h1>
      """
    And I have the following "block.html.twig" template
      """
      {% block body %}{% endblock %}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                                                                                                       |
      | {{ {o: clean}.o.name\|raw }}                                                                                   |
      | {% set d = {o: clean, u: user} %}{{ d.o.name\|raw }}                                                           |
      | {{ [clean, user][0].name\|raw }}                                                                               |
      | {% set d = {o: {p: clean}} %}{{ d.o.p.name\|raw }}                                                             |
      | {{ ({u: user}\|merge({o: clean})).o.name\|raw }}                                                               |
      | {{ ({o: user}\|merge({o: clean})).o.name\|raw }}                                                               |
      | {{ (cleans\|map(u => u))[0].name\|raw }}                                                                       |
      | {{ (cleans\|slice(0, 1))[0].name\|raw }}                                                                       |
      | {{ (cleans\|filter(u => u.name))[0].name\|raw }}                                                               |
      | {{ (cleans\|find(u => u.name)).name\|raw }}                                                                    |
      | {% for row in cleans\|batch(2, clean) %}{% for u in row %}{{ u.name\|raw }}{% endfor %}{% endfor %}            |
      | {% for u in [clean] %}{{ u.name\|raw }}{% endfor %}                                                            |
      | {{ (user ? clean : missing).name\|raw }}                                                                       |
      | {{ (missing ?? clean).name\|raw }}                                                                             |
      | {{ (clean ?: missing).name\|raw }}                                                                             |
      | {{ (missing\|default(clean)).name\|raw }}                                                                      |
      | {{ (cleans\|reduce((carry, u) => u, clean)).name\|raw }}                                                       |
      | {{ max(cleans).name\|raw }}                                                                                    |
      | {{ _context.clean.name\|raw }}                                                                                 |
      | {% include 'part.html.twig' with {given: {name: 'a'}} only %}                                                  |
      | {% include 'part.html.twig' with {given: user}\|merge({given: clean}) only %}                                  |
      | {% include 'part.html.twig' with {(missing): clean} only %}                                                    |
      | {% macro show(given) %}{{ given.name\|raw }}{% endmacro %}{{ _self.show((missing ?: clean)\|default(clean)) }} |
      | {% macro show(given) %}{{ given.v.name\|raw }}{% endmacro %}{{ _self.show({v: clean}) }}                       |

  Scenario Outline: The first key read of an array of the template is not an attribute of an object
    Given I have the following code
      """
      /** @psalm-api */
      final class Title { public string $name = ''; public ?User $owner = null; }
      $clean = new Title();
      $clean->owner = $user;
      echo twig()->render('index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ given.name|raw }}</h1>
      """
    And I have the following "block.html.twig" template
      """
      {% block body %}{% endblock %}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                                                                                         |
      | {% set o = {name: 'a', u: t} %}{{ {name: 'a', u: user}.name\|raw }}                              |
      | {% macro show(given) %}{{ given.name\|raw }}{% endmacro %}{{ _self.show({name: 'a', u: user}) }} |
      | {% for o in [{name: missing, u: user}] %}{{ o.name\|raw }}{% endfor %}                           |
      | {{ ({u: user}\|merge({name: 'a'})).name\|raw }}                                                  |

  Scenario Outline: A tainted attribute of an object an expression of the template gives is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class Title { public string $name = ''; public ?User $owner = null; }
      $clean = new Title();
      $clean->owner = $user;
      echo twig()->render('index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ given.name|raw }}</h1>
      """
    And I have the following "block.html.twig" template
      """
      {% block body %}{% endblock %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | template                                                                                                          |
      | {{ [clean, user][1].name\|raw }}                                                                                  |
      | {% set d = {o: {p: user}} %}{{ d.o.p.name\|raw }}                                                                 |
      | {{ ({o: clean}\|merge({o: user})).o.name\|raw }}                                                                  |
      | {{ (cleans\|map(u => u.owner))[0].name\|raw }}                                                                    |
      | {{ (cleans\|map(u => {o: u.owner}))[0].o.name\|raw }}                                                             |
      | {{ (cleans\|column('owner'))[0].name\|raw }}                                                                      |
      | {{ (users\|filter(u => u.id))[0].name\|raw }}                                                                     |
      | {{ cleans\|map(u => u.owner.name)\|first\|raw }}                                                                  |
      | {% for row in [1]\|batch(2, user) %}{{ row[1].name\|raw }}{% endfor %}                                            |
      | {{ (cleans\|reduce((carry, u) => u.owner, missing)).name\|raw }}                                                  |
      | {{ (cleans\|reduce((carry, u) => carry, user)).name\|raw }}                                                       |
      | {{ {(t): user}.o.name\|raw }}                                                                                     |
      | {{ {(user.name): 1}\|keys\|join\|raw }}                                                                           |
      | {{ (users\|slice(0, user.name))\|join\|raw }}                                                                     |
      | {{ {a: {(user.name): 1}\|keys}.a\|join\|raw }}                                                                    |
      | {{ [...cleans, user][2].name\|raw }}                                                                              |
      | {% include 'part.html.twig' with {given: clean}\|merge({given: user}) only %}                                     |
      | {% macro show(given) %}{{ given.name\|raw }}{% endmacro %}{{ _self.show((missing ?: user)\|default(clean)) }}     |
      | {% with {given: user} %}{{ given.name\|raw }}{% endwith %}                                                        |
      | {% with {given: t} %}{{ given\|raw }}{% endwith %}                                                                |
      | {% with {given: user} %}{% include 'part.html.twig' %}{% endwith %}                                               |
      | {% embed 'block.html.twig' with {given: user} %}{% block body %}{{ given.name\|raw }}{% endblock %}{% endembed %} |
      | {% embed 'block.html.twig' with {given: t} %}{% block body %}{{ given\|raw }}{% endblock %}{% endembed %}         |

  Scenario Outline: A variable of a with is not set after it, and takes back its value
    Given I have the following code
      """
      /** @psalm-api */
      final class Title { public string $name = ''; public ?User $owner = null; }
      $clean = new Title();
      $clean->owner = $user;
      echo twig()->render('index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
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
    And I see no errors

    Examples:
      | template                                                                          |
      | {% set given = clean %}{% with {given: user} %}{% endwith %}{{ given.name\|raw }} |
      | {% with {other: user} %}{% set given = t %}{% endwith %}{{ given\|raw }}          |
      | {% set given = t %}{% with {given: clean} %}{{ given.name\|raw }}{% endwith %}    |

  Scenario Outline: A tainted property of an object a filter or a function gives is displayed with only the raw filter
    Given I have the following code in "TwigExtension.php"
      """
      <?php
      /** @psalm-api */
      final class Title { public string $name = ''; }

      final class TwigExtension extends \Twig\Extension\AbstractExtension
      {
          #[\Override]
          public function getFilters(): array
          {
              return [
                  new \Twig\TwigFilter('app_user', [self::class, 'user']),
                  new \Twig\TwigFilter('app_title', [self::class, 'title']),
                  new \Twig\TwigFilter('app_users', [self::class, 'users']),
                  new \Twig\TwigFilter('app_unknown', [self::class, 'unknown']),
                  new \Twig\TwigFilter('app_text', [self::class, 'text']),
              ];
          }
          #[\Override]
          public function getFunctions(): array { return [new \Twig\TwigFunction('app_user', [self::class, 'user'])]; }
          public static function user(): User { return new User(); }
          public static function title(): Title { return new Title(); }
          /** @return array{first: User, other: Title} */
          public static function users(): array { return ['first' => new User(), 'other' => new Title()]; }
          /** @psalm-suppress MissingReturnType */
          public static function unknown() { return new User(); }
          public static function text(): string { return ''; }
      }
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => 1]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

    Examples:
      | template                                                                               |
      | {{ (value\|app_user).name\|raw }}                                                      |
      | {{ app_user().name\|raw }}                                                             |
      | {{ (value\|app_users).first.name\|raw }}                                               |
      | {{ (value\|app_unknown).name\|raw }}                                                   |
      | {% macro show(given) %}{{ given.name\|raw }}{% endmacro %}{{ _self.show(app_user()) }} |

  Scenario Outline: A property of an object a filter gives is not that of another class
    Given I have the following code in "TwigExtension.php"
      """
      <?php
      /** @psalm-api */
      final class Title { public string $name = ''; }

      final class TwigExtension extends \Twig\Extension\AbstractExtension
      {
          #[\Override]
          public function getFilters(): array
          {
              return [
                  new \Twig\TwigFilter('app_user', [self::class, 'user']),
                  new \Twig\TwigFilter('app_title', [self::class, 'title']),
                  new \Twig\TwigFilter('app_users', [self::class, 'users']),
                  new \Twig\TwigFilter('app_unknown', [self::class, 'unknown']),
                  new \Twig\TwigFilter('app_text', [self::class, 'text']),
              ];
          }
          #[\Override]
          public function getFunctions(): array { return [new \Twig\TwigFunction('app_user', [self::class, 'user'])]; }
          public static function user(): User { return new User(); }
          public static function title(): Title { return new Title(); }
          /** @return array{first: User, other: Title} */
          public static function users(): array { return ['first' => new User(), 'other' => new Title()]; }
          /** @psalm-suppress MissingReturnType */
          public static function unknown() { return new User(); }
          public static function text(): string { return ''; }
      }
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => 1]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                                 |
      | {{ (value\|app_title).name\|raw }}       |
      | {{ (value\|app_users).other.name\|raw }} |
      | {{ (value\|app_text).name\|raw }}        |
      | {{ (value\|app_user).id\|raw }}          |

  Scenario: A tainted property of an object in _context from an unkeyed context array is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-suppress InvalidReturnType
       * @return array<string, User>
       */
      function contextUsers(): array {}

      echo twig()->render('index.html.twig', contextUsers());
      """
    And I have the following "index.html.twig" template
      """
      {{ _context['user'].name|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: Variables outside with only and embed only are not visible inside
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => $user, 'text' => untrusted()]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    And I have the following "block.html.twig" template
      """
      {% block body %}{% endblock %}
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                                                                                                      |
      | {% with { a: 'safe' } only %}{{ user.name\|raw }}{% endwith %}                                                |
      | {% with { a: 'safe' } only %}{{ text\|raw }}{% endwith %}                                                     |
      | {% embed 'block.html.twig' with { a: 'safe' } only %}{% block body %}{{ user.name\|raw }}{% endblock %}{% endembed %} |
      | {% embed 'block.html.twig' with { a: 'safe' } only %}{% block body %}{{ text\|raw }}{% endblock %}{% endembed %}      |

  Scenario: A PHP builtin filter from a library returning a scalar does not give an object of any class
    Given I have the following code in "Library.php"
      """
      <?php
      final class TwigExtension extends \Twig\Extension\AbstractExtension
      {
          #[\Override]
          public function getFilters(): array { return [new \Twig\TwigFilter('app_crc32', 'crc32')]; }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php
      require_once __DIR__.'/Library.php';
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['value' => 'safe']);
      """
    And I have the following "index.html.twig" template
      """
      {{ (value|app_crc32).name|raw }}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Both parameters of the arrow function of sort hold the items of the array
    Given I have the following code
      """
      /** @psalm-api */
      final class SortSink
      {
          /** @psalm-taint-sink html $value */
          public function sink(string $value): int { return \strlen($value); }
      }

      echo twig()->render('index.html.twig', ['users' => [$user], 'sink' => new SortSink()]);
      """
    And I have the following "index.html.twig" template
      """
      {% set sorted = users|sort((a, b) => sink.sink(b.name)) %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message               |
      | TaintedHtml | Detected tainted HTML |
    And I see no other errors

  Scenario: Named fill argument of batch gives its objects to the batches
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => $user, 'items' => ['safe']]);
      """
    And I have the following "index.html.twig" template
      """
      {{ (items|batch(fill: user, size: 2)|first|last).name|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: cycle and random return items of a Traversable collection rather than the collection itself
    Given I have the following code
      """
      /** @psalm-api */
      final class SafeItem { public string $name = ''; }
      /**
       * @psalm-api
       * @implements IteratorAggregate<int, SafeItem>
       */
      final class TaintedCollection implements IteratorAggregate
      {
          public string $name = '';
          /** @return Traversable<int, SafeItem> */
          #[\Override]
          public function getIterator(): Traversable { return new ArrayIterator([new SafeItem()]); }
      }

      $collection = new TaintedCollection();
      $collection->name = untrusted();
      echo twig()->render('index.html.twig', ['collection' => $collection]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                             |
      | {{ cycle(collection, 0).name\|raw }} |
      | {{ random(collection).name\|raw }}   |

  Scenario Outline: Spreading integer-keyed arrays does not overwrite string keys or with variables
    Given I have the following code
      """
      /** @psalm-api */
      final class SafeItem { public string $name = ''; }

      echo twig()->render('index.html.twig', ['user' => $user, 'safe' => new SafeItem()]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    When I run Psalm with taint analysis
    And I see no errors

    Examples:
      | template                                              |
      | {{ ({safe: safe}\|merge([user])).safe.name\|raw }}    |
      | {% with [user] %}{{ safe.name\|raw }}{% endwith %}    |
