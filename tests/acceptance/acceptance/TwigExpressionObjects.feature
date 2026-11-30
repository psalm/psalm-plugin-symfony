@symfony-common
Feature: Twig objects of expressions
  The objects the filters, the functions, the conditions and the arrays of a template give can be of any class, unless
  the analysis can tell where they come from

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
