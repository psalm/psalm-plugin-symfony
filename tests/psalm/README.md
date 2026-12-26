# Tests of what Psalm reports with the plugin

Each PHP file in `fixtures/` checks one rule of the plugin, which its first line tells. Psalm has to report exactly the issues of the `// error:` comments, on the next line or on their own one, and to infer the types of the `assertType()` calls. A line without a comment is a case too: nothing may be reported there.

Run all of them with `composer test:psalm`, or some with `composer test:psalm -- <path>`.

## Where a fixture belongs

A directory with a `psalm.xml` is a suite. Psalm analyzes all fixtures of a suite together, so a fixture needs another suite only if it needs another configuration.

| Suite | What it is for |
|---|---|
| `default` | Everything that needs no other suite: types, issues, and taints in PHP code. |
| `container` | What the plugin reads from the XML file of the container. |
| `dead-code`, `dead-code-container` | Code that Symfony, Doctrine and Twig call, without and with a container. |
| `twig` | What a template does with its variables: printing, loops, includes, macros, filters of Twig. |
| `twig-attributes` | Which attribute of which object a template reads, also through magic methods. |
| `twig-extensions` | Filters, functions, tests and escapers of the project. |
| `twig-render-methods`, `twig-root-path`, `twig-cached-templates`, `twig-without-templates` | The options of the plugin that tell how to find and render templates. |
| `twig-template-files` | What happens when Psalm scans a `.twig` file. |
| `twig-channels` | Variables that hold something else than they print. |
| `live-component`, `symfony-ai` | Packages that are not installed here. A stub declares their classes. |
| `isolated`, `symfony-ai-unknown-variables` | Fixtures that would change the results of others. |
| `no-taint-analysis`, `php-8.5` | Psalm without taint analysis, and with syntax that needs PHP 8.5. |

## Templates

A fixture of a Twig suite writes its templates where it renders them. `untrusted()` gives input of the user.

```php
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ name|raw }}', ['name' => untrusted()]);
```

The templates that it includes, extends or imports are the third argument:

```php
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" %}', ['name' => untrusted()], ['part' => '{{ name|raw }}']);
```

Only tests about finding a template have it in a file.

## Cases in one fixture

Psalm follows a taint through a function, a method or a property once. If two cases of a suite share one, the first can hide the second, or taint it. So each case that sends a taint through PHP code has a method or a class of its own. Two templates never share anything, even if they are equal.

## Features

Some need more context than their names give:

| Feature | What it is about |
|---|---|
| `ArrayKeys` | A key, a loop or the `varargs` of a macro gives the objects that the type of the array declares there. |
| `AsController` | Invokable controllers are used, although no code calls them. |
| `AttributeChains` | A chain of attributes gives what its last object gives, whatever variables, includes, macros and recursion it goes through. |
| `AttributeProviderGivesAttributes` | Other plugins can provide attributes through `AttributeProviderInterface`. |
| `AutowireMethodOf` | The attribute exists since Symfony 7.1. |
| `Callables` | A filter, a function or a test of a template calls its PHP callable as PHP does: the arguments go into the parameters, and what the body returns comes out. |
| `ContainerDeadCode` | The container creates its services, also those behind an alias, so their constructors and the methods it calls are used. |
| `ContainerDependency` | Injecting the container as a dependency goes against the best practices of Symfony, so it is reported. |
| `ContainerService`, `ContainerXml` | The result type of `ContainerInterface::get()`, without and with the XML file of the container. |
| `Doctrine/RepositoryStringShortcutIsReported` | The best practices of Symfony prefer the class of the entity to `AppBundle:Entity`. |
| `Escapers` | Escaping removes only the taints that its strategy encodes. |
| `ExpressionResults` | The objects that the filters, functions, conditions and arrays of a template give keep their class. |
| `ExtensionsOfContainer` | The plugin builds the Twig extensions that the container names, without their services. |
| `MethodsOfLaterVersions` | The stub of a method that a later version of Symfony added does not hide that an older one lacks it. |
| `NamingConventions` | Names of services and parameters that break the naming conventions. |
| `Printing` | Twig escapes for HTML text wherever a value is printed. Where that is not enough (in code, at the start of a URL, in an unquoted attribute value), the value before its escaping is a sink at the line of the template. |
| `RouteAnnotation` | `Symfony\Component\Routing\Annotation\Route` is still a route attribute before Symfony 8.0, which removed it. |
| `TaintHandlers` | The plugins that add and remove the taints of calls (`AddTaintsInterface` and `RemoveTaintsInterface`) are given the PHP call that a template makes. |
| `Taints/ControllerArguments` | The arguments that Symfony gives a controller from the request are input, unless a requirement, a regexp or the type restricts them. |
| `Taints/ResponseHeaders` | Input must not get into the headers of a response. The headers of a request are not sent to anyone. |
| `TwigCallables` | Twig calls the methods of the filters, functions and tests that extensions declare. |
| `UnknownClasses` | An object of an unknown class gives nothing of other classes. Unions, intersections, generics and `static` are resolved. |
| `Validator/ErrorNamesAreNotInherited` | Symfony 7 removed `Constraint::$errorNames` in favour of the `ERROR_NAMES` constant. |
