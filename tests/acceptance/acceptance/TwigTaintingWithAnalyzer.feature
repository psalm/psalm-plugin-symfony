@symfony-common
Feature: Twig tainting with analyzer

  Background:
    Given I have the following config
      """
      <?xml version="1.0"?>
      <psalm totallyTyped="true">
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
        <issueHandlers>
          <UnusedVariable errorLevel="info"/>
        </issueHandlers>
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
      """

  Scenario: The twig rendering has no parameters
    Given I have the following code
      """
      twig()->render('index.html.twig');
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        Nothing.
      </h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A template generating PHP code is not parsed as PHP
    Given I have the following code
      """
      twig()->render('index.php.twig', ['name' => 'Foo']);
      """
    And I have the following "index.php.twig" template
      """
      <?php

      final class {{ name }} {
      }
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: One parameter of the twig rendering is tainted but autoescaping is on
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted }}
      </h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter is only the condition of what is displayed
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1 class="{{ untrusted ? 'set' : 'unset' }}">
        {{ (untrusted == 'a')|raw }} {{ (untrusted is empty)|raw }} {{ (untrusted|length + 1)|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter is a branch of what is displayed with the raw filter
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ (untrusted ? untrusted : 'none')|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message               |
      | TaintedHtml           | Detected tainted HTML |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter goes through a filter whose PHP callable returns a number
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|length|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter goes through a filter whose PHP callable returns what it is given, and is displayed with the raw filter
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|upper|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message               |
      | TaintedHtml           | Detected tainted HTML |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: One tainted parameter of the twig template is rendered with only the raw filter but the not displayed
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: One tainted parameter of the twig template is displayed with only the raw filter
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: One tainted parameter (in a variable) of the twig template (named in a variable) is displayed with only the raw filter
    Given I have the following code
      """
      $untrustedParameters = ['untrusted' => $_GET['untrusted']];
      $template = 'index.html.twig';

      echo twig()->render($template, $untrustedParameters);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: One tainted parameter of the twig rendering is displayed with some filter followed by the raw filter
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|upper|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: One tainted parameter of the twig rendering is displayed with the raw filter followed by some other filter
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|raw|upper }}
      </h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: One parameter of the twig rendering is tainted with inheritance
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "base.html.twig" template
      """
      Base
      {% block body %}{% endblock %}
      """
    And I have the following "index.html.twig" template
      """
      {% extends 'base.html.twig' %}

      {% block body %}
      <h1>
        {{ untrusted|raw }}
      </h1>
      {% endblock %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: One tainted parameter of the twig template is displayed with autoescaping deactivated
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      {% autoescape false %}
      <h1>
        {{ untrusted }}
      </h1>
      {% endautoescape %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: One tainted parameter of the twig template is assigned to a variable and this variable is displayed
    Given I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And I have the following "index.html.twig" template
      """
      {% set some_local_var = untrusted %}
      {% set displayed_var = some_local_var %}
      <h1>
        {{ displayed_var|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: One tainted parameter of the twig (oddly located) template is displayed with only the raw filter
    Given I have the following config
      """
      <?xml version="1.0"?>
      <psalm totallyTyped="true">
        <projectFiles>
          <directory name="."/>
          <directory name="layouts"/>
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
          <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
            <twigRootPath>layouts</twigRootPath>
          </pluginClass>
        </plugins>
      </psalm>
      """
    And I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('index.html.twig', ['untrusted' => $untrusted]);
      """
    And the template root directory is "layouts"
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A template of a project without the templates directory is named after its path in the project
    Given I have the following config
      """
      <?xml version="1.0"?>
      <psalm totallyTyped="true">
        <projectFiles>
          <directory name="."/>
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
    And I have the following code
      """
      $untrusted = $_GET['untrusted'];
      echo twig()->render('views/index.html.twig', ['untrusted' => $untrusted]);
      """
    And the template root directory is "views"
    And I have the following "index.html.twig" template
      """
      <h1>
        {{ untrusted|raw }}
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted attribute of a parameter of the twig template is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => ['name' => $_GET['untrusted']]]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted attribute of a parameter of the twig template is displayed with autoescaping on
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => ['name' => $_GET['untrusted']]]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.name }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: The items of a tainted parameter of the twig template are displayed in a loop with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['items' => [$_GET['untrusted']]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for item in items %}
        <li>{{ item|raw }}</li>
      {% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: Another attribute of a parameter with a tainted attribute is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['user' => ['name' => $_GET['untrusted'], 'id' => 'literal']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.id|raw }}{{ user['id']|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of an object parameter of the twig template is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter of the twig template is displayed with autoescaping on
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.name }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Another property of an object parameter with a tainted property is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.id|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What the getter of an attribute of an object parameter returns, tainted, is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class User
      {
          private string $name = '';

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setName(string $name): void
          {
              $this->name = $name;
          }

          public function getName(): string
          {
              return $this->name;
          }

          /** @psalm-pure */
          public function getId(): string
          {
              return 'literal';
          }
      }

      $user = new User();
      $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What a method of an object parameter returns, tainted, is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class User
      {
          private string $name = '';

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setName(string $name): void
          {
              $this->name = $name;
          }

          public function getName(): string
          {
              return $this->name;
          }

          /** @psalm-pure */
          public function getId(): string
          {
              return 'literal';
          }
      }

      $user = new User();
      $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.getName()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What the getter of another attribute of an object parameter returns is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class User
      {
          private string $name = '';

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setName(string $name): void
          {
              $this->name = $name;
          }

          public function getName(): string
          {
              return $this->name;
          }

          /** @psalm-pure */
          public function getId(): string
          {
              return 'literal';
          }
      }

      $user = new User();
      $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.id|raw }}{{ user.getId()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What the getter of an attribute of the objects of a parameter returns, tainted, is displayed in a loop with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class User
      {
          private string $name = '';

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setName(string $name): void
          {
              $this->name = $name;
          }

          public function getName(): string
          {
              return $this->name;
          }

          /** @psalm-pure */
          public function getId(): string
          {
              return 'literal';
          }
      }

      $user = new User();
      $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
      echo twig()->render('index.html.twig', ['users' => [$user]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for user in users %}<li>{{ user.name|raw }}</li>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What the getter of an attribute of the objects of a traversable parameter returns, tainted, is displayed in a loop with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class User
      {
          private string $name = '';

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setName(string $name): void
          {
              $this->name = $name;
          }

          public function getName(): string
          {
              return $this->name;
          }

          /** @psalm-pure */
          public function getId(): string
          {
              return 'literal';
          }
      }

      $user = new User();
      $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
      echo twig()->render('index.html.twig', ['users' => new ArrayIterator([$user])]);
      """
    And I have the following "index.html.twig" template
      """
      {% for user in users %}<li>{{ user.name|raw }}</li>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What the implementation of the getter of an attribute of an interface parameter returns, tainted, is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-mutable
       */
      interface Named
      {
          /** @psalm-capabilities read-props */
          public function getName(): string;
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class User implements Named
      {
          private string $name = '';

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setName(string $name): void
          {
              $this->name = $name;
          }

          #[\Override]
          public function getName(): string
          {
              return $this->name;
          }
      }

      /** @psalm-capabilities read-props|write-this-props|write-refs|read-globals */
      function named(): Named
      {
          $user = new User();
          $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');

          return $user;
      }

      echo twig()->render('index.html.twig', ['user' => named()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ user.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter, set to a variable, is displayed with only the raw filter by an included template
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% set author = user %}<h1>{% include 'part.html.twig' %}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {{ author.name|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: Another attribute of the first item of a parameter with a tainted attribute is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['users' => [rand() => ['name' => $_GET['untrusted'], 'id' => 'literal']]]);
      """
    And I have the following "index.html.twig" template
      """
      {% set first = users|first %}
      {% set last = users|last %}
      <h1>{{ first.id|raw }}{{ last['id']|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: The tainted attribute of the first item of a parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['users' => [['name' => $_GET['untrusted'], 'id' => 'literal']]]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ (users|first).name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: The first character of a tainted parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['name' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ name|first|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object held by a property of an object parameter is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ organization.manager.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object held by a property of an object parameter is displayed with autoescaping on
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ organization.manager.name }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Another property of an object held by a property of an object parameter is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ organization.manager.id|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What the getter of an attribute of what a method of an object parameter returns, tainted, is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class User
      {
          private string $name = '';

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setName(string $name): void
          {
              $this->name = $name;
          }

          public function getName(): string
          {
              return $this->name;
          }
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          private ?User $manager = null;

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setManager(User $manager): void
          {
              $this->manager = $manager;
          }

          public function getManager(): ?User
          {
              return $this->manager;
          }
      }

      $user = new User();
      $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
      $organization = new Organization();
      $organization->setManager($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ organization.getManager().name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What the getters of a chain of attributes of the objects of a typed list parameter return, tainted, is displayed in a loop with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class User
      {
          private string $name = '';

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setName(string $name): void
          {
              $this->name = $name;
          }

          public function getName(): string
          {
              return $this->name;
          }
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          private ?User $manager = null;

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function setManager(User $manager): void
          {
              $this->manager = $manager;
          }

          public function getManager(): ?User
          {
              return $this->manager;
          }
      }

      /**
       * @return list<Organization>
       *
       * @psalm-capabilities read-props|write-this-props|write-refs|read-globals
       */
      function organizations(): array
      {
          $user = new User();
          $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
          $organization = new Organization();
          $organization->setManager($user);

          return [$organization];
      }

      echo twig()->render('index.html.twig', ['organizations' => organizations()]);
      """
    And I have the following "index.html.twig" template
      """
      {% for organization in organizations %}<li>{{ organization.manager.name|raw }}</li>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted key of what a property of an unknown type of an object parameter holds is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class Organization
      {
          public mixed $extra = null;
      }

      $organization = new Organization();
      $organization->extra = ['name' => $_GET['untrusted']];
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ organization.extra.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed in a loop with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% for user in organization.users %}<li>{{ user.name|raw }}</li>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed in a loop with autoescaping on
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% for user in organization.users %}<li>{{ user.name }}</li>{% endfor %}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of a variable set to an object held by a property of an object parameter is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% set manager = organization.manager %}<h1>{{ manager.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: Another property of a variable set to an object held by a property of an object parameter is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% set manager = organization.manager %}<h1>{{ manager.id|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed with only the raw filter by a template included in a loop over them
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% for user in organization.users %}{% include 'part.html.twig' %}{% endfor %}
      """
    And I have the following "part.html.twig" template
      """
      <li>{{ user.name|raw }}</li>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed with autoescaping on by a template included in a loop over them
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% for user in organization.users %}{% include 'part.html.twig' %}{% endfor %}
      """
    And I have the following "part.html.twig" template
      """
      <li>{{ user.name }}</li>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed with only the raw filter by a template embedded in a loop over them
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% for user in organization.users %}{% embed 'part.html.twig' %}{% endembed %}{% endfor %}
      """
    And I have the following "part.html.twig" template
      """
      <li>{{ user.name|raw }}</li>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object held by a property of an object parameter, given to an included template with `with`, is displayed with only the raw filter
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{% include 'part.html.twig' with {member: organization.manager} %}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {{ member.name|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A loop variable over the objects of a typed list a getter of an object parameter returns is not given to a template included with `only`
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% for user in organization.users %}{% include 'part.html.twig' only %}{% endfor %}
      """
    And I have the following "part.html.twig" template
      """
      <li>{{ user.name|raw }}</li>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed with only the raw filter by an included template looping over them, given with `with`
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% include 'part.html.twig' with {users: organization.users} %}
      """
    And I have the following "part.html.twig" template
      """
      {% for u in users %}<li>{{ u.name|raw }}</li>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed with only the raw filter by an included template looping over them, set to a variable
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% set users = organization.users %}{% include 'part.html.twig' %}
      """
    And I have the following "part.html.twig" template
      """
      {% for u in users %}<li>{{ u.name|raw }}</li>{% endfor %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed with autoescaping on by an included template looping over them
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% include 'part.html.twig' with {users: organization.users} %}
      """
    And I have the following "part.html.twig" template
      """
      {% for u in users %}<li>{{ u.name }}</li>{% endfor %}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: The keys of a parameter with tainted items are displayed in a loop with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['items' => ['literal' => $_GET['untrusted']]]);
      """
    And I have the following "index.html.twig" template
      """
      {% for key, item in items %}
        <li>{{ key|raw }}</li>
      {% endfor %}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter given to a function is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ max(untrusted, 'literal')|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to a method returning it is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      final class Price
      {
          /** @psalm-pure */
          public function formatPrice(string $currency): string
          {
              return '1 '.$currency;
          }
      }

      echo twig()->render('index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.formatPrice(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to a getter returning it, called by the name of its attribute, is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      final class Price
      {
          /** @psalm-pure */
          public function getFormattedPrice(string $currency): string
          {
              return '1 '.$currency;
          }
      }

      echo twig()->render('index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.formattedPrice(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What a specialized method of an object parameter returns of a tainted argument of a PHP call is not displayed by a call of the template with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Organization
      {
          public string $id = '';

          /** @psalm-taint-specialize */
          public function getUrl(string $section): string
          {
              return '/organization/'.$this->id.'/'.$section;
          }
      }

      $organization = new Organization();
      echo twig()->render('index.html.twig', [
          'organization' => $organization,
          'url' => $organization->getUrl(is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''),
      ]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ organization.getUrl('literal')|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter given to a specialized method of an object parameter returning it is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Organization
      {
          public string $id = '';

          /** @psalm-taint-specialize */
          public function getUrl(string $section): string
          {
              return '/organization/'.$this->id.'/'.$section;
          }
      }

      $organization = new Organization();
      echo twig()->render('index.html.twig', [
          'organization' => $organization,
          'url' => $organization->getUrl('literal'),
          'untrusted' => $_GET['untrusted'],
      ]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ organization.getUrl(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What a specialized method of an object parameter returns of a tainted argument of a PHP call is displayed by that call
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Organization
      {
          public string $id = '';

          /** @psalm-taint-specialize */
          public function getUrl(string $section): string
          {
              return '/organization/'.$this->id.'/'.$section;
          }
      }

      $organization = new Organization();
      echo $organization->getUrl(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ organization.getUrl('literal') }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to a method not returning it is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      final class Price
      {
          /** @psalm-pure */
          public function formatPrice(string $currency, string $city = ''): string
          {
              return '' === $city ? '1 '.$currency : '1';
          }
      }

      echo twig()->render('index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.formatPrice('literal', untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What a PHP call stores under a key, tainted, is displayed with only the raw filter by a method call of the template reading that key
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Cache
      {
          /** @var array<string, string> */
          private array $values = [];

          /** @var array<string, string> */
          private array $defaults = [];

          /**
           * @psalm-flow ($value) -> Cache::$data[$key]
           * @psalm-capabilities read-props|write-this-props|write-refs
           */
          public function remember(string $key, string $value): void
          {
              $this->values[$key] = $value;
          }

          /**
           * @psalm-flow Cache::$data[$key] -> return
           * @psalm-capabilities read-props
           */
          public function recall(string $key): string
          {
              return $this->defaults[$key] ?? '';
          }
      }

      $cache = new Cache();
      $cache->remember('name', (is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''));
      echo twig()->render('index.html.twig', ['cache' => $cache]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ cache.recall('name')|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What a PHP call stores under a key, tainted, is not displayed by a method call of the template reading another key
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Cache
      {
          /** @var array<string, string> */
          private array $values = [];

          /** @var array<string, string> */
          private array $defaults = [];

          /**
           * @psalm-flow ($value) -> Cache::$data[$key]
           * @psalm-capabilities read-props|write-this-props|write-refs
           */
          public function remember(string $key, string $value): void
          {
              $this->values[$key] = $value;
          }

          /**
           * @psalm-flow Cache::$data[$key] -> return
           * @psalm-capabilities read-props
           */
          public function recall(string $key): string
          {
              return $this->defaults[$key] ?? '';
          }
      }

      $cache = new Cache();
      $cache->remember('name', (is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''));
      echo twig()->render('index.html.twig', ['cache' => $cache]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ cache.recall('title')|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What a PHP call stores under a key, tainted, is displayed with only the raw filter by a method call of the template reading a key it does not know
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Cache
      {
          /** @var array<string, string> */
          private array $values = [];

          /** @var array<string, string> */
          private array $defaults = [];

          /**
           * @psalm-flow ($value) -> Cache::$data[$key]
           * @psalm-capabilities read-props|write-this-props|write-refs
           */
          public function remember(string $key, string $value): void
          {
              $this->values[$key] = $value;
          }

          /**
           * @psalm-flow Cache::$data[$key] -> return
           * @psalm-capabilities read-props
           */
          public function recall(string $key): string
          {
              return $this->defaults[$key] ?? '';
          }
      }

      $cache = new Cache();
      $cache->remember('name', (is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''));
      echo twig()->render('index.html.twig', ['cache' => $cache, 'key' => (is_string($_GET['key']) ? $_GET['key'] : '')]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ cache.recall(key)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter stored under a key by a method call of the template is displayed with only the raw filter by a PHP call reading that key
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Cache
      {
          /** @var array<string, string> */
          private array $values = [];

          /** @var array<string, string> */
          private array $defaults = [];

          /**
           * @psalm-flow ($value) -> Cache::$data[$key]
           * @psalm-capabilities read-props|write-this-props|write-refs
           */
          public function remember(string $key, string $value): void
          {
              $this->values[$key] = $value;
          }

          /**
           * @psalm-flow Cache::$data[$key] -> return
           * @psalm-capabilities read-props
           */
          public function recall(string $key): string
          {
              return $this->defaults[$key] ?? '';
          }
      }

      $cache = new Cache();
      echo twig()->render('index.html.twig', ['cache' => $cache, 'untrusted' => (is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
      echo $cache->recall('name');
      """
    And I have the following "index.html.twig" template
      """
      {{ cache.remember('name', untrusted) }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to a sink of a method called in an escaped print is reported
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      final class Runner
      {
          /**
           * @psalm-pure
           * @psalm-taint-sink shell $command
           */
          public function launchJob(string $command): string
          {
              return '' === $command ? '' : 'ran';
          }
      }

      echo twig()->render('index.html.twig', ['runner' => new Runner(), 'untrusted' => (is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ runner.launchJob(untrusted) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type         | Message                     |
      | TaintedShell | Detected tainted shell code |
    And I see no other errors

  Scenario: What a variable holds besides an object is not displayed through a method of the object returning something else
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Comment
      {
          private int $views = 0;

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function view(): void
          {
              ++$this->views;
          }

          /** @psalm-pure */
          public function getIdStr(): string
          {
              return 'literal';
          }
      }

      echo twig()->render('index.html.twig', ['item' => $_GET['untrusted']]);
      echo twig()->render('index.html.twig', ['item' => new Comment()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.getIdStr()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What a variable holds besides an object is not displayed through a method that unrelated classes have
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Comment
      {
          private int $views = 0;

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function view(): void
          {
              ++$this->views;
          }

          /** @psalm-pure */
          public function getIdStr(): string
          {
              return 'literal';
          }
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Photo
      {
          private int $likes = 0;

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function like(): void
          {
              ++$this->likes;
          }

          /** @psalm-pure */
          public function getIdStr(): string
          {
              return 'literal';
          }
      }

      echo twig()->render('index.html.twig', ['item' => $_GET['untrusted']]);
      echo twig()->render('index.html.twig', ['item' => new Comment()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.getIdStr()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What a variable holds besides an object is not displayed through a method that unrelated classes specialized by instance have, not returning what their objects hold
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Comment
      {
          private int $views = 0;

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function view(): void
          {
              ++$this->views;
          }

          /** @psalm-pure */
          public function getIdStr(): string
          {
              return 'literal';
          }
      }

      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Photo
      {
          /** @psalm-pure */
          public function getIdStr(): string
          {
              return 'literal';
          }
      }

      echo twig()->render('index.html.twig', ['item' => $_GET['untrusted']]);
      echo twig()->render('index.html.twig', ['item' => new Comment()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.getIdStr()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What an object specialized by instance holds is not displayed through a method of its class not returning it
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Box
      {
          public function __construct(public string $value)
          {
          }

          /** @psalm-pure */
          public function getIdStr(): string
          {
              return 'literal';
          }
      }

      echo twig()->render('index.html.twig', ['item' => new Box(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.getIdStr()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What an object specialized by instance holds is not displayed through a method of its class reading it but not returning it
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Box
      {
          public function __construct(public string $value)
          {
          }

          public function getIdStr(): string
          {
              return '' === $this->value ? 'empty' : 'literal';
          }
      }

      echo twig()->render('index.html.twig', ['item' => new Box(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.getIdStr()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: What an object specialized by instance holds is displayed with only the raw filter through a method of its parent class returning what an override returns of it
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-immutable
       */
      class Base
      {
          public function __construct(public string $value)
          {
          }

          public function me(): self
          {
              return $this->pick();
          }

          protected function pick(): self
          {
              return new self('literal');
          }
      }

      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Child extends Base
      {
          #[\Override]
          protected function pick(): self
          {
              return $this;
          }
      }

      echo twig()->render('index.html.twig', ['item' => new Child(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.me().value|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What an object held by an object specialized by instance holds is displayed with only the raw filter through a method of its parent class returning what an override returns of it
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Inner
      {
          public function __construct(private string $value)
          {
          }

          public function getValue(): string
          {
              return $this->value;
          }
      }

      /**
       * @psalm-api
       * @psalm-immutable
       */
      class Base
      {
          public function __construct(protected Inner $inner)
          {
          }

          public function getInner(): Inner
          {
              return $this->pick();
          }

          protected function pick(): Inner
          {
              return new Inner('literal');
          }
      }

      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Child extends Base
      {
          #[\Override]
          protected function pick(): Inner
          {
              return $this->inner;
          }
      }

      echo twig()->render('index.html.twig', ['item' => new Child(new Inner(is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''))]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.getInner().getValue()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What an object specialized by instance holds is displayed through a method that unrelated classes have
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-taint-specialize
       * @psalm-immutable
       */
      final class Box
      {
          public function __construct(private string $value)
          {
          }

          public function getIdStr(): string
          {
              return $this->value;
          }
      }

      /**
       * @psalm-api
       * @psalm-immutable
       */
      final class Photo
      {
          /** @psalm-pure */
          public function getIdStr(): string
          {
              return 'literal';
          }
      }

      echo twig()->render('index.html.twig', ['item' => new Box(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.getIdStr()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: What a builtin object holds is displayed with only the raw filter through a method of its class giving it back
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['bag' => new ArrayObject([$_GET['untrusted']])]);
      """
    And I have the following "index.html.twig" template
      """
      <ul>{% for value in bag.getArrayCopy() %}<li>{{ value|raw }}</li>{% endfor %}</ul>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: What a builtin object holds is not displayed through a method of its class not giving it back
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['bag' => new ArrayObject([$_GET['untrusted']])]);
      """
    And I have the following "index.html.twig" template
      """
      <p>{{ bag.<method>()|raw }}</p>
      """
    When I run Psalm with taint analysis
    And I see no errors
    Examples:
      | method   |
      | count    |
      | getFlags |

  Scenario: What a builtin object holds is displayed with only the raw filter through the only method of its name giving it back
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['bag' => new ArrayObject([$_GET['untrusted']])]);
      """
    And I have the following "index.html.twig" template
      """
      <ul>{% for value in bag.exchangeArray([]) %}<li>{{ value|raw }}</li>{% endfor %}</ul>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: The tainted item of a literal key of a builtin object is displayed with only the raw filter through a method of its class giving it back
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['bag' => new ArrayObject(['untrusted' => $_GET['untrusted'], 'literal' => 'literal'])]);
      """
    And I have the following "index.html.twig" template
      """
      <p>{{ bag.offsetGet('untrusted')|raw }}</p>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: What a generator yields or returns is displayed with only the raw filter through the method giving it back
    Given I have the following code
      """
      /**
       * @return Generator<int, mixed, mixed, mixed>
       * @psalm-capabilities read-globals
       */
      function generate(): Generator
      {
          yield $_GET['yielded'];

          return $_GET['returned'];
      }

      echo twig()->render('index.html.twig', ['generator' => generate()]);
      """
    And I have the following "index.html.twig" template
      """
      <p>{{ generator.<method>()|raw }}</p>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors
    Examples:
      | method    |
      | getReturn |
      | current   |

  Scenario: What an object specialized by instance holds is displayed with only the raw filter through the only method of its name
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-taint-specialize
       * @psalm-immutable
       */
      final class Box
      {
          public function __construct(private string $value)
          {
          }

          public function getBoxedValue(): string
          {
              return $this->value;
          }
      }

      echo twig()->render('index.html.twig', ['item' => new Box(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.boxedValue()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: What a variable holds besides an object is not displayed through a method of the object named like a method of a builtin or stubbed class
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Comment
      {
          private int $views = 0;

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function view(): void
          {
              ++$this->views;
          }

          /** @psalm-pure */
          public function <method>(): string
          {
              return 'literal';
          }
      }

      echo twig()->render('index.html.twig', ['item' => $_GET['untrusted']]);
      echo twig()->render('index.html.twig', ['item' => new Comment()]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ item.<method>()|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors
    Examples:
      | method     |
      | getContent |
      | getMessage |

  Scenario: A tainted parameter given to a method that unrelated classes have is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      final class Price
      {
          public function formatPrice(string $currency): string
          {
              return '' === $currency ? '1' : '2';
          }
      }

      /**
       * @psalm-api
       * @psalm-pure
       */
      final class Discount
      {
          public function formatPrice(string $currency): string
          {
              return '' === $currency ? '1' : '2';
          }
      }

      echo twig()->render('index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.formatPrice(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to a method and its override, neither returning it, is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      abstract class BasePrice
      {
          public function formatPrice(string $currency): string
          {
              return '' === $currency ? '1' : '2';
          }
      }

      /**
       * @psalm-api
       * @psalm-pure
       */
      final class Price extends BasePrice
      {
          #[\Override]
          public function formatPrice(string $currency): string
          {
              return '' === $currency ? '1' : '2';
          }
      }

      echo twig()->render('index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.formatPrice(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A number made by a Twig filter of what a method returns is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      final class Price
      {
          public function formatPrice(string $currency): string
          {
              return '1 '.$currency;
          }
      }

      echo twig()->render('index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.formatPrice(untrusted)|length|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter given to a method no class has is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['price' => new stdClass(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.unknownMethod(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to a method that no class has but __call returns is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      final class PriceProxy
      {
          /** @param list<mixed> $arguments */
          public function __call(string $name, array $arguments): string
          {
              return $name.' '.(string) $arguments[0];
          }
      }

      echo twig()->render('index.html.twig', ['price' => new PriceProxy(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.formatPrice(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to a method that no class has and __call doesn't return is displayed with only the raw filter
    Given I have the following code
      """
      /**
       * @psalm-api
       * @psalm-pure
       */
      final class PriceProxy
      {
          /** @param list<mixed> $arguments */
          public function __call(string $name, array $arguments): string
          {
              return [] === $arguments ? $name : '1';
          }
      }

      echo twig()->render('index.html.twig', ['price' => new PriceProxy(), 'untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ price.formatPrice(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A variable set from an expression using a tainted parameter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% set greeting = 'Hello ' ~ untrusted %}
      <h1>{{ greeting|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter of the twig template is displayed with only the raw filter, then escaped
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted|raw }}</h1>
      <p>{{ untrusted }}</p>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter is displayed with only the raw filter by an included template
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{% include 'part.html.twig' %}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {{ untrusted|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to an included template with `with` is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{% include 'part.html.twig' with {value: untrusted} %}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {{ value|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: An included template only given its own variables does not display a tainted parameter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{% include 'part.html.twig' with {value: 'safe'} only %}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {{ value|raw }} {{ untrusted|raw }}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: One tainted parameter of a twig template outside of the template root directory is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('views/index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And the template root directory is "views"
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted|raw }}</h1>
      """
    And the template root directory is "templates"
    And I have the following "layout.html.twig" template
      """
      <html></html>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario Outline: A twig template the analysis cannot parse is reported
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>
        <template>
      </h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                   | Message                                                   |
      | UnanalyzedTwigTemplate | The taints of the Twig template are not analyzed: <error> |
    And I see no other errors
    And I see the "UnanalyzedTwigTemplate" issue at line 2 of "templates/index.html.twig"

    Examples:
      | template                             | error                                     |
      | {{ untrusted\|some_unknown_filter }} | Unknown "some_unknown_filter" filter.     |
      | {{ some_unknown_function() }}        | Unknown "some_unknown_function" function. |
      | {% some_unknown_tag %}               | Unknown "some_unknown_tag" tag.           |

  Scenario: The issue of a twig template the analysis cannot parse can be suppressed
    Given I have the following config
      """
      <?xml version="1.0"?>
      <psalm totallyTyped="true">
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
        <issueHandlers>
          <UnusedVariable errorLevel="info"/>
          <PluginIssue name="UnanalyzedTwigTemplate" errorLevel="info"/>
        </issueHandlers>
      </psalm>
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {{ untrusted|some_unknown_filter }}
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: The other templates than one the analysis cannot parse are analyzed
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted }}</h1>
      """
    And I have the following "other.html.twig" template
      """
      {{ name|some_unknown_filter }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                   | Message                                                                                 |
      | UnanalyzedTwigTemplate | The taints of the Twig template are not analyzed: Unknown "some_unknown_filter" filter. |
    And I see no other errors

  Scenario: Two tainted parameters of the twig template are displayed with only the raw filter, the second one
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['first' => $_GET['first'], 'second' => $_GET['second']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ first }}</h1>
      <p>{{ second|raw }}</p>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A parameter of a twig template rendered elsewhere with a tainted parameter of the same name is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('other.html.twig', ['untrusted' => $_GET['untrusted']]);
      echo twig()->render('index.html.twig', ['untrusted' => strtoupper('literal')]);
      """
    And I have the following "other.html.twig" template
      """
      <h1>{{ untrusted }}</h1>
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: Two expressions of a line of the twig template, only one of which uses a tainted parameter, are displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['safe' => ['name' => 'literal'], 'untrusted' => ['name' => $_GET['untrusted']]]);
      """
    And I have the following "index.html.twig" template
      """
      {% set name = untrusted.name %}<h1>{{ safe.name|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter given to a filter is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ 'Hello %s'|format(untrusted)|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A variable set from a tainted parameter, then set in a condition, is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted'], 'condition' => true]);
      """
    And I have the following "index.html.twig" template
      """
      {% set value = untrusted %}
      {% if condition %}
        {% set value = 'literal' %}
      {% endif %}
      <h1>{{ value|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter with the name of a loop variable is displayed with only the raw filter after the loop
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['item' => $_GET['untrusted'], 'items' => ['literal']]);
      """
    And I have the following "index.html.twig" template
      """
      {% for item in items %}{% endfor %}
      <h1>{{ item|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter set by an included template is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{% include 'part.html.twig' %}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {% set untrusted = untrusted|default('literal') %}
      {{ untrusted|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter is displayed with only the raw filter by a template included by an included template
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{% include 'part.html.twig' %}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {% include 'subpart.html.twig' %}
      """
    And I have the following "subpart.html.twig" template
      """
      {{ untrusted|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to an included template with `with` and a variable is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% set variables = {value: untrusted} %}
      <h1>{% include 'part.html.twig' with variables %}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {{ value|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter is displayed with only the raw filter by a template included with the include function
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ include('part.html.twig') }}</h1>
      """
    And I have the following "part.html.twig" template
      """
      {{ untrusted|raw }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to an embedded template is displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% embed 'part.html.twig' with {value: untrusted} %}{% endembed %}
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ value|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter is displayed with only the raw filter by a block overridden by an embed
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% embed 'part.html.twig' %}
        {% block content %}{{ untrusted|raw }}{% endblock %}
      {% endembed %}
      """
    And I have the following "part.html.twig" template
      """
      <h1>{% block content %}{% endblock %}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: An embedded template only given its own variables does not display a tainted parameter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% embed 'part.html.twig' with {value: 'literal'} only %}{% endembed %}
      """
    And I have the following "part.html.twig" template
      """
      <h1>{{ value|raw }} {{ untrusted|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter is displayed with only the raw filter by the template a twig template extends
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% extends 'base.html.twig' %}
      {% block content %}{% endblock %}
      """
    And I have the following "base.html.twig" template
      """
      <title>{{ untrusted|raw }}</title>
      {% block content %}{% endblock %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter goes through an escaping filter whose name matches a pattern, and is displayed with the raw filter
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
          <service id="app.twig_extension" class="App\TwigExtension"/>
        </services>
      </container>
      """
    And I have the following code in "TwigExtension.php"
      """
      <?php

      namespace App;

      use Twig\Extension\AbstractExtension;
      use Twig\TwigFilter;

      final class TwigExtension extends AbstractExtension
      {
          #[\Override]
          public function getFilters(): array
          {
              return [new TwigFilter('*_escape', [self::class, 'escape'])];
          }

          /**
           * @psalm-pure
           * @psalm-taint-escape html
           * @psalm-taint-escape has_quotes
           */
          public static function escape(string $strategy, string $value): string
          {
              return 'html' === $strategy ? htmlspecialchars($value, ENT_QUOTES) : $value;
          }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php

      require_once __DIR__.'/TwigExtension.php';
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted|html_escape|raw }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter given to a macro is displayed escaped by the macro
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro bold(value) %}<b>{{ value }}</b>{% endmacro %}
      <h1>{{ _self.bold(untrusted) }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter given to a macro is displayed with only the raw filter by the macro
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro bold(value) %}<b>{{ value|raw }}</b>{% endmacro %}
      <h1>{{ _self.bold(untrusted) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given by name to the macro parameter displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro link(label, url) %}<a href="{{ url }}">{{ label|raw }}</a>{% endmacro %}
      <h1>{{ _self.link(url: '/', label: untrusted) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to the macro parameter displayed escaped, another one being displayed with only the raw filter
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro link(label, url) %}<a href="{{ url }}">{{ label|raw }}</a>{% endmacro %}
      <h1>{{ _self.link('<i>home</i>', untrusted) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type             | Message                     |
      | TaintedUrlScheme | Detected tainted URL scheme |
    And I see no other errors

  Scenario: A macro parameter with the name of a tainted parameter is displayed with only the raw filter, given something else
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro bold(untrusted) %}<b>{{ untrusted|raw }}</b>{% endmacro %}
      <h1>{{ _self.bold('safe') }} {{ untrusted }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter given to a macro beyond its parameters is displayed with only the raw filter by the macro
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro all() %}{{ varargs|join(', ')|raw }}{% endmacro %}
      <h1>{{ _self.all('safe', untrusted) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      <h1>{{ _self.show(user) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed escaped by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name }}</b>{% endmacro %}
      <h1>{{ _self.show(user) }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of an object parameter given to a macro parameter of its name is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(user) %}<b>{{ user.name|raw }}</b>{% endmacro %}
      <h1>{{ _self.show(user) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of the objects of a typed list a getter of an object parameter returns is displayed with only the raw filter by a macro looping over them
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro list(users) %}{% for u in users %}<li>{{ u.name|raw }}</li>{% endfor %}{% endmacro %}
      <ul>{{ _self.list(organization.users) }}</ul>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro of the template imported as a variable is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% import _self as m %}{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      <h1>{{ m.show(user) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro of the template imported by name is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% from _self import show %}{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      <h1>{{ show(user) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro of another template imported as a variable is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% import 'macros.html.twig' as m %}
      <h1>{{ m.show(user) }}</h1>
      """
    And I have the following "macros.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro of another template imported by name is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% from 'macros.html.twig' import show as display %}
      <h1>{{ display(user) }}</h1>
      """
    And I have the following "macros.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through a variable set to what it gives
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      {% set shown = _self.show(user) %}<h1>{{ shown }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter given to a macro is displayed with only the raw filter by the macro through a variable set to what it gives
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['name' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(value) %}<b>{{ value|raw }}</b>{% endmacro %}
      {% set shown = _self.show(name) %}<h1>{{ shown }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter set to a variable is not displayed with autoescaping on, next to a macro
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['name' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(value) %}<b>{{ value }}</b>{% endmacro %}
      {% set shown = name %}<h1>{{ shown }}{{ _self.show(name) }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of an object parameter given to a macro beyond its parameters is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show() %}{% for person in varargs %}<b>{{ person.name|raw }}</b>{% endfor %}{% endmacro %}
      <h1>{{ _self.show(user) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter unpacked into the arguments of a macro is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      <h1>{{ _self.show(...[user]) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter of the template is not displayed by a macro, which does not see it
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['name' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show() %}<b>{{ name|raw }}</b>{% endmacro %}
      <h1>{{ _self.show() }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of an object parameter given to a macro is not displayed with autoescaping on through a concatenation with what the macro gives
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      <h1>{{ _self.show(user) ~ '' }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through a variable set to a variable set to what it gives
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      {% set shown = _self.show(user) %}{% set copy = shown %}<h1>{{ copy }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through the default filter on a variable set to what it gives
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      {% set shown = _self.show(user) %}<h1>{{ shown|default('') }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through a condition
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      <h1>{{ user ? _self.show(user) : '' }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through a variable set to a condition giving what it gives
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user, 'name' => $_GET['name'], 'shown' => (bool) $_GET['shown']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      {% set shown = shown ? _self.show(user) : '' %}<h1>{{ shown }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through a variable set to a variable that may hold what it gives
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user, 'name' => $_GET['name'], 'shown' => (bool) $_GET['shown']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      {% set shown = name %}{% if user %}{% set shown = _self.show(user) %}{% endif %}{% set copy = shown %}<h1>{{ copy }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter set to a variable that may also hold what a macro gives is not displayed with autoescaping on
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user, 'name' => $_GET['name'], 'shown' => (bool) $_GET['shown']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show() %}<b>safe</b>{% endmacro %}
      {% set shown = name %}{% if user %}{% set shown = _self.show() %}{% endif %}{% set copy = shown %}<h1>{{ copy }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted parameter in a condition also giving what a macro gives is not displayed with autoescaping on through a variable set to it
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user, 'name' => $_GET['name'], 'shown' => (bool) $_GET['shown']]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show() %}<b>safe</b>{% endmacro %}
      {% set shown = shown ? _self.show() : name %}<h1>{{ shown }}</h1>
      """
    When I run Psalm with taint analysis
    And I see no errors

  Scenario: A tainted property of an object parameter given to a macro by several calls is displayed with only the raw filter by the macro
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro field(label, value) %}{{ label }}: {{ value|raw }}{% endmacro %}
      {{ _self.field('id', user.id) }}
      {{ _self.field('name', user.name) }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is not displayed by the macro reading another property
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.id|raw }}</b>{% endmacro %}
      <h1>{{ _self.show(user) }}</h1><p>{{ user.name }}</p>
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through a variable set to a property of it
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(organization) %}{% set manager = organization.manager %}<b>{{ manager.name|raw }}</b>{% endmacro %}
      <h1>{{ _self.show(organization) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of the objects of a typed list a property of an object parameter holds is displayed with only the raw filter by a macro looping over them
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /**
       * @psalm-api
       * @psalm-capabilities read-props|write-this-props|write-refs
       */
      final class Organization
      {
          /** @var list<User> */
          private array $users = [];

          /** @psalm-capabilities read-props|write-this-props|write-refs */
          public function addUser(User $user): void
          {
              $this->users[] = $user;
          }

          /** @return list<User> */
          public function getUsers(): array
          {
              return $this->users;
          }
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->addUser($user);
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro list(organization) %}{% for u in organization.users %}<li>{{ u.name|raw }}</li>{% endfor %}{% endmacro %}
      <ul>{{ _self.list(organization) }}</ul>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by a macro it calls
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      {% macro outer(organization) %}{{ _self.show(organization.manager) }}{% endmacro %}
      <h1>{{ _self.outer(organization) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter given to a macro is displayed with only the raw filter by a macro of another template it calls
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      /** @psalm-api */
      final class Organization
      {
          public ?User $manager = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $organization = new Organization();
      $organization->manager = $user;
      echo twig()->render('index.html.twig', ['organization' => $organization]);
      """
    And I have the following "index.html.twig" template
      """
      {% import 'macros.html.twig' as m %}
      <h1>{{ m.outer(organization) }}</h1>
      """
    And I have the following "macros.html.twig" template
      """
      {% import 'leaves.html.twig' as leaves %}
      {% macro outer(organization) %}{{ leaves.show(organization.manager) }}{% endmacro %}
      """
    And I have the following "leaves.html.twig" template
      """
      {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object a property of an object parameter holds is displayed with only the raw filter by a macro calling itself
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public ?User $manager = null;
      }

      $manager = new User();
      $manager->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $user = new User();
      $user->manager = $manager;
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% macro chain(person) %}<b>{{ person.name|raw }}</b>{% if person.manager %}{{ _self.chain(person.manager) }}{% endif %}{% endmacro %}
      <h1>{{ _self.chain(user) }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter is displayed with only the raw filter through macros of two templates calling each other, called by the first
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% import 'b.html.twig' as b %}
      {% macro outer(p) %}{{ b.middle(p) }}{% endmacro %}
      {% macro leaf(p) %}{{ p.name|raw }}{% endmacro %}
      {{ _self.outer(user) }}
      """
    And I have the following "b.html.twig" template
      """
      {% import 'index.html.twig' as a %}
      {% macro middle(p) %}{{ a.leaf(p) }}{% endmacro %}
      {% macro unused(p) %}{{ p.id }}{% endmacro %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter is displayed with only the raw filter through macros of two templates calling each other, called by the second
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% import 'b.html.twig' as b %}
      {{ b.middle(user) }}
      """
    And I have the following "b.html.twig" template
      """
      {% import 'a.html.twig' as a %}
      {% macro middle(p) %}{{ a.leaf(p) }}{% endmacro %}
      {% macro unused(p) %}{{ p.id }}{% endmacro %}
      """
    And I have the following "a.html.twig" template
      """
      {% import 'b.html.twig' as b %}
      {% macro outer(p) %}{{ b.middle(p) }}{% endmacro %}
      {% macro leaf(p) %}{{ p.name|raw }}{% endmacro %}
      {{ _self.outer(user) }}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of a property of an object parameter is displayed with only the raw filter through macros of two templates calling each other with other properties
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public ?User $child = null;
          public ?User $next = null;
      }

      $child = new User();
      $child->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      $user = new User();
      $user->child = $child;
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% import 'b.html.twig' as b %}
      {{ b.b(user) }}
      """
    And I have the following "b.html.twig" template
      """
      {% import 'a.html.twig' as a %}
      {% macro b(p) %}{{ a.a(p.child) }}{% endmacro %}
      """
    And I have the following "a.html.twig" template
      """
      {% import 'b.html.twig' as b %}
      {% macro a(p) %}{{ p.name|raw }}{{ b.b(p.next) }}{% endmacro %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter is displayed with only the raw filter through macros of two templates calling each other, called by the template of the first
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public ?User $child = null;
          public ?User $next = null;
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% import 'a.html.twig' as a %}
      {{ a.a(user) }}
      """
    And I have the following "b.html.twig" template
      """
      {% import 'a.html.twig' as a %}
      {% macro b(p) %}{{ a.a(p.child) }}{% endmacro %}
      """
    And I have the following "a.html.twig" template
      """
      {% import 'b.html.twig' as b %}
      {% macro a(p) %}{{ p.name|raw }}{{ b.b(p.next) }}{% endmacro %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted property of an object parameter is displayed with only the raw filter through macros of three templates calling each other in a circle
    Given I have the following code
      """
      /** @psalm-api */
      final class User
      {
          public string $name = '';
          public string $id = '';
      }

      $user = new User();
      $user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
      echo twig()->render('index.html.twig', ['user' => $user]);
      """
    And I have the following "index.html.twig" template
      """
      {% import 'b.html.twig' as b %}
      {% macro first(p) %}{{ b.second(p) }}{% endmacro %}
      {% macro leaf(p) %}{{ p.name|raw }}{% endmacro %}
      {{ _self.first(user) }}
      """
    And I have the following "b.html.twig" template
      """
      {% import 'c.html.twig' as c %}
      {% macro second(p) %}{{ c.third(p) }}{% endmacro %}
      """
    And I have the following "c.html.twig" template
      """
      {% import 'index.html.twig' as a %}
      {% macro third(p) %}{{ a.leaf(p) }}{% endmacro %}
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter goes through the filters of an attribute extension, and is displayed with the raw filter
    Given I have the "twig/twig" package satisfying the ">=3.21"
    And I have the following config
      """
      <?xml version="1.0"?>
      <psalm totallyTyped="true" autoloader="autoload.php">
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
            <call method="addExtension"><argument type="service" id=".twig.extension.app"/></call>
          </service>
          <service id=".twig.extension.app" class="Twig\Extension\AttributeExtension">
            <argument>App\TwigRuntime</argument>
          </service>
        </services>
      </container>
      """
    And I have the following code in "TwigRuntime.php"
      """
      <?php

      namespace App;

      use Twig\Attribute\AsTwigFilter;

      /**
       * @psalm-pure
       * @psalm-suppress UnusedClass
       */
      final class TwigRuntime
      {
          /**
           * @psalm-pure
           * @psalm-taint-escape html
           * @psalm-taint-escape has_quotes
           */
          #[AsTwigFilter('html_escape')]
          public static function escape(string $value): string
          {
              return htmlspecialchars($value, ENT_QUOTES);
          }

          /**
           * @psalm-pure
           */
          #[AsTwigFilter('pass_through')]
          public static function passThrough(string $value): string
          {
              return $value;
          }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php

      require_once __DIR__.'/TwigRuntime.php';
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted|html_escape|raw }}</h1>
      <h2>{{ untrusted|pass_through|raw }}</h2>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: A tainted parameter is displayed with the raw filter when an extension cannot be instantiated without its constructor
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
          <service id="app.twig_extension" class="App\TwigExtension"/>
        </services>
      </container>
      """
    And I have the following code in "TwigExtension.php"
      """
      <?php

      namespace App;

      use Twig\Extension\AbstractExtension;
      use Twig\TwigFilter;

      /**
       * @psalm-pure
       */
      final class Escaper
      {
          /**
           * @psalm-pure
           */
          public function escape(string $value): string
          {
              return htmlspecialchars($value, ENT_QUOTES);
          }
      }

      final class TwigExtension extends AbstractExtension
      {
          public function __construct(private Escaper $escaper)
          {
          }

          #[\Override]
          public function getFilters(): array
          {
              return [new TwigFilter('app_escape', [$this->escaper, 'escape'])];
          }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php

      require_once __DIR__.'/TwigExtension.php';
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted|raw }}</h1>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: An extension whose constructor needs no arguments is built with it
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
          <service id="app.twig_extension" class="App\TwigExtension"/>
        </services>
      </container>
      """
    And I have the following code in "TwigExtension.php"
      """
      <?php

      namespace App;

      use Twig\Extension\AbstractExtension;
      use Twig\TwigFilter;

      /**
       * @psalm-pure
       */
      final class Escaper
      {
      }

      final class TwigExtension extends AbstractExtension
      {
          public function __construct(private ?Escaper $escaper = null)
          {
          }

          #[\Override]
          public function getFilters(): array
          {
              if (null === $this->escaper) {
                  $this->escaper = new Escaper();
              }

              return [new TwigFilter('app_escape', [self::class, 'escape'])];
          }

          /**
           * @psalm-pure
           * @psalm-taint-escape html
           * @psalm-taint-escape has_quotes
           */
          public static function escape(string $value): string
          {
              return htmlspecialchars($value, ENT_QUOTES);
          }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php

      require_once __DIR__.'/TwigExtension.php';
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted|app_escape|raw }}</h1>
      <h2>{{ untrusted|raw }}</h2>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: An extension whose constructor fails without its services is built without it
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
          <service id="app.twig_extension" class="App\TwigExtension"/>
        </services>
      </container>
      """
    And I have the following code in "TwigExtension.php"
      """
      <?php

      namespace App;

      use Twig\Extension\AbstractExtension;
      use Twig\TwigFilter;

      final class TwigExtension extends AbstractExtension
      {
          public function __construct(?\Stringable $prefix = null)
          {
              if (null === $prefix) {
                  throw new \LogicException('The prefix service is missing.');
              }
          }

          #[\Override]
          public function getFilters(): array
          {
              return [new TwigFilter('app_escape', [self::class, 'escape'])];
          }

          /**
           * @psalm-pure
           * @psalm-taint-escape html
           * @psalm-taint-escape has_quotes
           */
          public static function escape(string $value): string
          {
              return htmlspecialchars($value, ENT_QUOTES);
          }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php

      require_once __DIR__.'/TwigExtension.php';
      """
    And I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <h1>{{ untrusted|app_escape|raw }}</h1>
      <h2>{{ untrusted|raw }}</h2>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors
