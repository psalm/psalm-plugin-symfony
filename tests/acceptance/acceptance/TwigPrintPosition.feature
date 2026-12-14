@symfony-common
Feature: Twig print positions
  Twig escapes for HTML text wherever a value is printed. Where in the markup that isn't enough (in code, at the start
  of a URL, in an unquoted attribute value), the value before its escaping is a sink at the line of the template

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
          <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin"/>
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
      """

  Scenario Outline: A value escaped for HTML in code is reported
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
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
      | template                                                                              |
      | <script>var x = {{ untrusted }};</script>                                             |
      | <script type="module">go('{{ untrusted }}');</script>                                 |
      | <style>p { color: {{ untrusted }}; }</style>                                          |
      | <a onclick="go('{{ untrusted }}')">x</a>                                              |
      | <a href="/" ONCLICK='go("{{ untrusted }}")'>x</a>                                     |
      | <div style="color: {{ untrusted }}"></div>                                            |
      | <iframe srcdoc="{{ untrusted }}"></iframe>                                            |
      | <iframe sandbox="allow-scripts allow-same-origin" srcdoc="{{ untrusted }}"></iframe>  |
      | <iframe srcdoc="{{ untrusted }}" sandbox="allow-scripts"></iframe>                    |
      | <script>{{ untrusted\|e('html_attr') }}</script>                                      |
      | <script>{% if untrusted %}{{ untrusted }}{% endif %}</script>                         |

  Scenario Outline: A value at the start of a URL running code is reported
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted'], 'other' => 'a']);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type             | Message                     |
      | TaintedUrlScheme | Detected tainted URL scheme |
    And I see no other errors

    Examples:
      | template                                                                     |
      | <a href="{{ untrusted }}">x</a>                                              |
      | <a href=' {{ untrusted }}'>x</a>                                             |
      | <a href="java{{ untrusted }}">x</a>                                          |
      | <a href="javascript:{{ untrusted }}">x</a>                                   |
      | <a href="data:text/html,{{ untrusted }}">x</a>                               |
      | <a href="&{{ untrusted }}">x</a>                                             |
      | <a href="{{ other }}javascript:{{ untrusted }}">x</a>                        |
      | <a href="{% if other %}/path/{% endif %}{{ untrusted }}">x</a>               |
      | <a href="{% if other %}javascript:{% else %}/{% endif %}{{ untrusted }}">x</a> |
      | <form action="{{ untrusted }}"></form>                                       |
      | <button formaction="{{ untrusted }}">x</button>                              |
      | <iframe src="{{ untrusted }}"></iframe>                                      |
      | <a href="{{ untrusted\|e('html_attr') }}">x</a>                              |

  Scenario Outline: A value in an unquoted attribute value is reported
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                 | Message                                   |
      | TaintedHtmlAttribute | Detected tainted unquoted attribute value |
    And I see no other errors

    Examples:
      | template                            |
      | <div title={{ untrusted }}></div>   |
      | <img alt=x{{ untrusted }}>          |

  Scenario: A value starting an unquoted URL is reported for both
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <a href={{ untrusted }}>x</a>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                 | Message                                   |
      | TaintedUrlScheme     | Detected tainted URL scheme               |
      | TaintedHtmlAttribute | Detected tainted unquoted attribute value |
    And I see no other errors

  Scenario Outline: A value escaped for where it is printed is not reported
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <template>
      """
    When I run Psalm with taint analysis
    Then I see no errors

    Examples:
      | template                                                                   |
      | <p>{{ untrusted }}</p>                                                     |
      | <a href="/path/{{ untrusted }}">x</a>                                      |
      | <a href="https://example.com/{{ untrusted }}">x</a>                        |
      | <a href="?q={{ untrusted }}">x</a>                                         |
      | <a href="&/{{ untrusted }}">x</a>                                          |
      | <a href="{{ untrusted\|e('url') }}">x</a>                                  |
      | <img src="{{ untrusted }}">                                                |
      | <div title="{{ untrusted }}"></div>                                        |
      | <div title={{ untrusted\|e('html_attr') }}></div>                          |
      | <a onclick="go('{{ untrusted\|e('js') }}')">x</a>                          |
      | <script>var x = '{{ untrusted\|e('js') }}';</script>                       |
      | <div style="color: {{ untrusted\|e('css') }}"></div>                       |
      | <iframe sandbox="allow-scripts" srcdoc="{{ untrusted }}"></iframe>         |
      | <script></script><p>{{ untrusted }}</p>                                    |
      | <!-- <script> --><p>{{ untrusted }}</p>                                    |
      | <a href="{% if untrusted %}/path/{% else %}?q={% endif %}{{ untrusted }}">x</a> |

  Scenario: A block is in the position where the template displays it
    Given I have the following code
      """
      echo twig()->render('index.html.twig', ['untrusted' => $_GET['untrusted']]);
      """
    And I have the following "index.html.twig" template
      """
      <script>{% block code %}var x = {{ untrusted }};{% endblock %}</script>
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors
