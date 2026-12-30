<p align="center">
  <a href="https://psalm.dev"><img src="https://raw.githubusercontent.com/psalm/psalm.dev/master/assets/images/logo.svg" alt="Psalm" height="64" align="middle"></a>
  &nbsp;&nbsp;&nbsp;
  <a href="https://symfony.com"><picture><source media="(prefers-color-scheme: dark)" srcset="https://symfony.com/logos/symfony_white_02.png"><img src="https://symfony.com/logos/symfony_black_02.png" alt="Symfony" height="48" align="middle"></picture></a>
</p>

<h1 align="center">Symfony plugin for Psalm</h1>

<p align="center">
  <a href="https://packagist.org/packages/psalm/plugin-symfony"><img src="https://img.shields.io/packagist/v/psalm/plugin-symfony.svg" alt="Packagist version"></a>
  <a href="https://packagist.org/packages/psalm/plugin-symfony"><img src="https://img.shields.io/packagist/dt/psalm/plugin-symfony.svg" alt="Packagist downloads"></a>
  <a href="https://shepherd.dev/github/psalm/psalm-plugin-symfony"><img src="https://shepherd.dev/github/psalm/psalm-plugin-symfony/coverage.svg" alt="Type coverage"></a>
  <a href="https://github.com/psalm/psalm-plugin-symfony/actions/workflows/integrate.yaml?query=branch%3A5.x"><img src="https://github.com/psalm/psalm-plugin-symfony/actions/workflows/integrate.yaml/badge.svg?branch=5.x" alt="CI"></a>
</p>

### Installation

```
composer require --dev psalm/plugin-symfony
vendor/bin/psalm --init
vendor/bin/psalm-plugin enable psalm/plugin-symfony
```

### Versions & Dependencies

| Symfony Psalm Plugin | PHP        | Symfony    | Psalm   |
|----------------------|------------|------------|---------|
| ^5.10                | ^8.2       | 6, 7, 8    | 7       |
| <=5.9                | ^7.4, ^8.0 | 5, 6, 7, 8 | 5, 6, 7 |
| 4.x                  | ^7.4, ^8.0 | 4, 5, 6    | 4       |
| 3.x                  | ^7.1, ^8.0 | 4, 5, 6    | 4       |
| 2.x                  | ^7.1, ^8.0 | 4, 5       | 4       |
| 1.x                  | ^7.1       | 3, 4, 5    | 3       |

### Features

- Detects the `ContainerInterface::get()` result type. Works better if you [configure](#configuration) a compiled container XML file.
- Detects parameter return types from `ContainerInterface::getParameter()`.
- Supports [Service Subscribers](https://github.com/psalm/psalm-plugin-symfony/issues/20) from literal service maps and `#[SubscribedService]` getters. Dynamic maps use the compiled container XML.
- Infers locator service types from explicit `#[AutowireLocator]` maps, including `SubscribedService` entries, and checks unknown keys.
- Infers callable signatures from `#[AutowireCallable]`, `#[AutowireMethodOf]`, and `#[AutowireServiceClosure]`. Checks method targets and interface adapters.
- Detects return types from console arguments (`InputInterface::getArgument()`) and options (`InputInterface::getOption()`).
Enforces to use "InputArgument" and "InputOption" constants as a best practice.
- Detects Doctrine repository classes associated to entities when configured via annotations.
- Fixes `PossiblyInvalidArgument` for `Symfony\Component\HttpFoundation\Request::getContent()`.
The plugin determines the real return type by checking the given argument and marks it as either "string" or "resource".
- Detects the return type of `Symfony\Component\HttpFoundation\HeaderBag::get()` by checking the default value (third argument for < Symfony 4.4).
- Detects the return types of `Symfony\Component\Messenger\Envelope::last` and `Symfony\Component\Messenger\Envelope::all`, based on the provided argument.
- Reports unknown route names (`RouteNotFound`) and missing mandatory parameters (`MissingRouteParameter`) in the calls of `UrlGeneratorInterface::generate()`, `AbstractController::generateUrl()` and `AbstractController::redirectToRoute()`. The routes are read from `url_generating_routes.php` in the Symfony cache, next to the [configured](#configuration) container or in `var/cache/dev`: warm up the cache after changing routes.
- Taint analysis for Symfony.
- Taints the [controller arguments](#controller-arguments-tainting) Symfony takes from the request.
- Taints what the browser sends to [Symfony UX live components](#symfony-ux-live-components-tainting).
- Taints the [Symfony AI message templates](#symfony-ai-template-variables) with the variables rendered into them.
- Detects services and parameters [naming conventions](https://symfony.com/doc/current/contributing/code/standards.html#naming-conventions) violations.
- Complains when `Container` is injected in a service, and asks to use dependency-injection instead.
- Fixes `PropertyNotSetInConstructor` false positive issues:
  - $container in AbstractController
  - $context in ConstraintValidator classes
  - properties in custom `@Annotation` classes
  - public typed properties marked with `#[Required]` (setters marked with `#[Required]` are supported too). Reading such a property inside `__construct` is not reported, although it is only injected after construction.
- Psalter can fix `InvalidConsoleArgumentValue` and `InvalidConsoleOptionValue` (integer modes become `InputArgument`/`InputOption` constants) and `RepositoryStringShortcut` (class name strings become `Entity::class`), e.g. `vendor/bin/psalter --issues=RepositoryStringShortcut`.
- And [much more](https://github.com/psalm/psalm-plugin-symfony/tree/master/tests/acceptance/acceptance)!

### Configuration

If you follow the installation instructions, the psalm-plugin command will add this plugin configuration to the `psalm.xml` configuration file.

```xml
<?xml version="1.0"?>
<psalm errorLevel="1">
    <!--  project configuration -->

    <plugins>
        <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin" />
    </plugins>
</psalm>
```

To be able to detect return types of services using ID (generally starts with `@` in Symfony YAML config files. Ex: `logger` service)
`containerXml` must be provided.
Example:

```xml
<pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
    <containerXml>var/cache/dev/App_KernelDevDebugContainer.xml</containerXml>
</pluginClass>
```

This file path may change based on your Symfony version, file structure and environment settings.
Default files are:
- Symfony 3: `var/cache/dev/srcDevDebugProjectContainer.xml`
- Symfony 4: `var/cache/dev/srcApp_KernelDevDebugContainer.xml`
- Symfony 5+: `var/cache/dev/App_KernelDevDebugContainer.xml`

Multiple container files can be configured. In this case, the first valid file is taken into account.
If none of the given files is valid, a configuration exception is thrown.
Example:

```xml
<pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
    <containerXml>var/cache/dev/App_KernelDevDebugContainer.xml</containerXml>
    <containerXml>var/cache/dev/App_KernelTestDebugContainer.xml</containerXml>
</pluginClass>
```

If you're using PHP config files for Symfony 5.3+, you also need this for auto-loading of `Symfony\Config`:

```xml
<extraFiles>
    <directory name="var/cache/dev/Symfony/Config" /> <!-- https://github.com/psalm/psalm-plugin-symfony/issues/201 -->
</extraFiles>
```

If you're using Symfony's `env()` or `param()` functions in your PHP config files, you also need this for auto-loading them:

```xml
<stubs>
    <file name="vendor/symfony/dependency-injection/Loader/Configurator/ContainerConfigurator.php" />
</stubs>
```

If you're getting the following error

> MissingFile - config/preload.php - Cannot find file ...var/cache/prod/App_KernelProdContainer.preload.php to include

...you can suppress it like this:

```xml
<issueHandlers>
    <MissingFile> <!-- https://github.com/psalm/psalm-plugin-symfony/issues/205 -->
        <errorLevel type="suppress">
            <file name="config/preload.php" />
        </errorLevel>
    </MissingFile>
</issueHandlers>
```

#### Symfony version

By default, the plugin picks the stubs of `symfony/http-foundation`, `symfony/framework-bundle`, `symfony/serializer`
and `symfony/validator` by the installed version of each package, as projects can mix major versions (Laravel 13 can
install `symfony/http-kernel` 7.4 next to `symfony/http-foundation` 8.1). However, this might not be accurate if you
have Psalm installed globally. You can set the version of all of them explicitly using the `symfonyMajorVersion`
configuration option:

```xml
<pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
    <symfonyMajorVersion>6</symfonyMajorVersion>
</pluginClass>
```

### Twig tainting (experimental)

When it comes to taint analysis for Twig templates, there are currently two approaches:

 - The first one is based on a specific file analyzer (`Psalm\SymfonyPsalmPlugin\Twig\TemplateFileAnalyzer`) which leverages the Twig parser and visits the AST nodes.
 - The second one is based on the already compiled Twig templates, it only bridges calls from `Twig\Environment::render` to the actual `doRender` method of the compiled template.

#### Twig Analyzer

This approach is more robust since it relies on the official Twig parser and node visitor mechanisms.
For the moment, it is only able to detect simple tainted paths.

To leverage the real Twig file analyzer, you have to configure a checker and a scanner for the `.twig` extension as follows:

```xml
<fileExtensions>
   <extension name=".php" />
   <extension name=".twig" checker="/vendor/psalm/plugin-symfony/src/Twig/TemplateFileAnalyzer.php" scanner="/vendor/psalm/plugin-symfony/src/Twig/TemplateFileScanner.php"/>
</fileExtensions>
```

Without the scanner, Psalm also parses the templates as PHP, and reports parse errors for those containing `<?php`.

A template the analyzer can't parse, like one using a filter, a function or a tag it doesn't know, isn't analyzed, and raises an `UnanalyzedTwigTemplate` issue.
This usually means that the plugin doesn't know the Twig extensions of the application: [configure `containerXml`](#configuration).
To keep the issue from failing the analysis:

```xml
<issueHandlers>
    <PluginIssue name="UnanalyzedTwigTemplate" errorLevel="info"/>
</issueHandlers>
```

A template rendered, included or extended by a name the analyzer can't find, like those of a Twig namespace (`@App/page.html.twig`), raises no issue: the variables it is given aren't followed into it.

The analyzer follows the calls of `Twig\Environment::render()`, `AbstractController::render()` and `AbstractController::renderView()`, and of the methods overriding them.
If your application renders templates through methods of its own, add them to the plugin configuration with the arguments (counted from 0, by default 0 and 1) naming the template and giving its variables.
The calls of the methods overriding them, and of those of the classes implementing them when they are of an interface, are followed as well:

```xml
<pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
    <twigRenderMethod>App\View\Renderer::render</twigRenderMethod>
    <twigRenderMethod templateArgument="1" contextArgument="2">App\View\Mailer::send</twigRenderMethod>
</pluginClass>
```

A method naming its template relative to a directory given in another argument, like `fetch(__DIR__, 'page.html.twig', $context)`, takes that argument as `templateDirectoryArgument`.
The directory must resolve to a literal path in the project: a string, `__DIR__`, a constant or a variable of a literal value, or a concatenation of them.
The template is then the one at that path, named from the template root or, outside of it, from the project:

```xml
<pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
    <twigRenderMethod templateArgument="1" contextArgument="2" templateDirectoryArgument="0">App\View\Templates::fetch</twigRenderMethod>
</pluginClass>
```

A constant whose value Psalm does not know, like one defined at run time, takes its value in the template names and directories from a `twigConstant` (or, for a value known only to another plugin, like a path in the analysed project, from `TwigUtils::addConstant()`):

```xml
<pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
    <twigConstant name="TEMPLATE_DIR">/views</twigConstant>
</pluginClass>
```

The filters, functions and tests a template calls, the methods it calls on its variables, and the arrow functions it gives them go through their PHP callables like PHP calls.
The analyzer finds the callables in the extensions that the `twig` service of the `containerXml` adds, loaded by the `autoloader` of the Psalm configuration:

```php
final class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('trimmed', self::trimmed(...)),
            new TwigFilter('bold', self::bold(...)),
            new TwigFilter('shell', self::shell(...)),
        ];
    }

    public static function trimmed(string $text): string
    {
        return trim($text);
    }

    public static function bold(string $text): string
    {
        return '<b>' . htmlspecialchars($text, ENT_QUOTES) . '</b>';
    }

    public static function shell(string $command): string
    {
        return (string) shell_exec($command); // TaintedShell, from {{ name|shell }}
    }
}
```

```twig
{{ name|trimmed|raw }} {# TaintedHtml #}
{{ name|bold|raw }} {# safe #}
{{ names|map(n => n|trimmed)|join(', ')|raw }} {# TaintedHtml #}
{{ names|map(n => n|bold)|join(', ')|raw }} {# safe #}
{{ name|upper|raw }} {# TaintedHtml: a callable Psalm doesn't analyze returns its arguments #}
<script>var name = '{{ name|e('js') }}';</script> {# safe #}
{{ name|e('url')|raw }} {# safe #}
{{ name|e('csv')|raw }} {# TaintedHtml: no escaper registered for 'csv' #}
<script>var name = '{{ name }}';</script> {# no issue: a strategy isn't checked against its context #}
```

- A callable's `@psalm-taint-escape`, `@psalm-taint-sink` (conditional ones too, resolved with the call's literal arguments), `@psalm-flow`, `@psalm-taint-source` and `@psalm-taint-specialize` work as in PHP calls.
- `html`, `html_attr`, `js` and `css` remove `html` and `has_quotes`; `url` also removes `url_component` and `header`. A custom strategy goes through the escaper a `setEscaper()` call in the scanned PHP files registers.
- `attribute(item, name)` with a name only known when rendering may call any public method of `item`, and gives the name to its magic methods.
- An attribute that isn't a public property or a method of its object, like `user.name`, gives what `offsetGet()`, `__get()` (if there is an `__isset()`, without which Twig doesn't call it) or `__call()` returns; `user['name']` only what `offsetGet()` returns.
- A macro or a template calling itself is followed until it is given types it was already given. If it is given others each time, like an ever deeper array, arrays are not followed beyond the 8th call, and generic objects keep only their class.
- In an included template, a `needs_context` callable gets the including template's context (unless `only`) and the `with` variables.
- `AddTaintsInterface` and `RemoveTaintsInterface` handlers (like Psalm's own for `json_encode()` and `htmlspecialchars()`) get the call's PHP counterpart: a `FuncCall`, `StaticCall` or `MethodCall` with the template's literal arguments.

A plugin knowing more about the attributes of some classes, like those of an ORM whose `__get()` calls a method named after the attribute, can give their taint flows with an `AttributeProviderInterface` (experimental: it uses internal classes of Psalm, which can change in any release).
Register it before the analysis, for example in an `AfterCodebasePopulatedInterface` handler:

```php
final class AccessorProvider implements AfterCodebasePopulatedInterface, AttributeProviderInterface
{
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        Context::addAttributeProvider(self::class);
    }

    // public static function getAttributeSources(...)
}
```

[See the cases of the PHP callables.](https://github.com/psalm/psalm-plugin-symfony/blob/5.x/tests/acceptance/acceptance/TwigCallableBodies.feature)
[See the cases of the arrow functions, `attribute()`, the escaping strategies and the included contexts.](https://github.com/psalm/psalm-plugin-symfony/blob/5.x/tests/acceptance/acceptance/TwigArrowsAttributesEscapers.feature)
[See the cases of the taint handlers.](https://github.com/psalm/psalm-plugin-symfony/blob/5.x/tests/acceptance/acceptance/TwigTaintHandlers.feature)

[See the currently supported cases.](https://github.com/psalm/psalm-plugin-symfony/blob/master/tests/acceptance/acceptance/TwigTaintingWithAnalyzer.feature)

#### Cache Analyzer

This approach is "dirtier", since it tries to connect the taints from the application code to the compiled PHP code representing a given template.
It is theoretically able to detect more taints than the previous approach out-of-the-box, but it still lacks ways to handle inheritance and stuff like that.

To allow the analysis through the cached template files, you have to add the `twigCachePath` entry to the plugin configuration :

```xml
<pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin">
    <twigCachePath>/cache/twig</twigCachePath>
</pluginClass>
```

[See the currently supported cases.](https://github.com/psalm/psalm-plugin-symfony/blob/master/tests/acceptance/acceptance/TwigTaintingWithCachedTemplates.feature)

### Controller arguments tainting

The arguments Symfony gives a controller from the request are taint sources: the parameters of the path of its `#[Route]` attributes, and the arguments with `#[MapQueryParameter]`, `#[MapRequestHeader]`, `#[MapQueryString]` or `#[MapRequestPayload]`:

```php
final class PostController
{
    #[Route('/posts/{slug}/{title}', requirements: ['slug' => '[a-z0-9-]+'])]
    public function show(string $slug, string $title, #[MapQueryString] Filter $filter): Response
    {
        return new Response($slug     // no issue: the requirement lets no HTML through
            .$title                   // TaintedHtml
            .$filter->author);        // TaintedHtml
    }
}
```

An object made from the query string or the body takes the input through its constructor, its setters, its adders and its public properties, except those with `#[Ignore]`, and so do the objects of the project it holds. Its validation constraints and serialization groups are not taken into account, nor is `#[Ignore]` if the class is immutable.

A container parameter in a requirement (`'%app.supported_locales%'`) is read from the [`containerXml`](#configuration). Without it, the requirement is taken to let no taint through.

The parameters of routes configured in YAML, XML or PHP files are not sources, nor are those of the host of a route and the `AcceptHeader` objects of `#[MapRequestHeader]`.

[See the currently supported cases.](https://github.com/psalm/psalm-plugin-symfony/blob/5.x/tests/acceptance/acceptance/ControllerArgumentTainting.feature)

### Symfony UX live components tainting

The values the browser sends to a live component are taint sources: the live props with `writable: true` (or the
writable paths of `writable: [...]`, the properties of an object prop or the whole array prop) and those with `url`,
which the query string sets, the old value the `onUpdated` hooks of these props get, and the `#[LiveArg]` arguments of
the live actions and listeners:

```php
#[AsLiveComponent]
final class Chat
{
    #[LiveProp(writable: true)]
    public string $message = '';

    #[LiveProp]
    public string $topic = '';

    #[LiveAction]
    public function submit(#[LiveArg] string $tone): void
    {
        echo $this->message; // TaintedHtml
        echo $tone;          // TaintedHtml
        echo $this->topic;   // no issue: the browser sends it back with a checksum of the server
    }
}
```

The other live props aren't sources: the browser sends them back with a checksum the server checks. A `modifier` of
a live prop can change it at runtime, which the analysis doesn't see.

[See the currently supported cases.](https://github.com/psalm/psalm-plugin-symfony/blob/5.x/tests/acceptance/acceptance/LiveComponentTainting.feature)

### Symfony AI template variables

Symfony AI renders the variables of the `template_vars` option into the message templates (`Template::string()`, `Template::expression()`) only when a call runs, so Psalm does not see them in the templates. The plugin follows them from the options of `PlatformInterface::invoke()`, `AgentInterface::call()`, `Input::setOptions()` and `InvocationEvent::setOptions()` into the templates with a placeholder of their name, and the sinks the templates reach report them, such as the `llm_prompt` sink of a system prompt (`TaintedLlmPrompt`):

```php
$messages = new MessageBag(
    Message::forSystem(Template::string('You are helping {name}.')),
    Message::ofUser(Template::string('Tell me about {topic}')),
);

$platform->invoke('gpt-5', $messages, ['template_vars' => [
    'name' => $request->query->getString('name'), // TaintedLlmPrompt: rendered into the system prompt
    'topic' => $request->query->getString('topic'), // no issue: rendered into the user message only
]]);
```

The sinks are declared by Symfony AI: the plugin only connects the variables to the templates. Messages are built apart from the calls rendering them, so a template holds what every call gives to the variables it has a placeholder for. The variables of a call whose variable names Psalm does not know reach every template with a placeholder, and an expression template, or one whose content Psalm does not know, reads every variable.

[See the currently supported cases.](https://github.com/psalm/psalm-plugin-symfony/blob/5.x/tests/acceptance/acceptance/AiTemplateTainting.feature)

### Credits

- Plugin created by [@seferov](https://github.com/seferov)
- [@weirdan](https://github.com/weirdan) for [codeception psalm module](https://github.com/weirdan/codeception-psalm-module)
