# Contributing

## Pull requests

The PR title is a [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) header, because release notes are built from PR titles:

```text
<type>(<scope>): <description>
```

Example: `fix(console): keep the type of an option with a default value`

1. Pick the type by what the change does for plugin users. Take the first rule that matches:
    * `revert`: undoes an earlier change
    * `fix`: removes a false positive, a wrong inferred type or a crash
    * `feat`: adds a check, an option or a more precise type
    * `perf`: makes analysis faster without changing its results
    * otherwise the purpose: `refactor`, `test`, `docs`, `build` (dependencies), `ci` or `chore`
2. The scope is optional. Use the feature area: `container`, `console`, `doctrine`, `twig`, `taint`, `stubs`.
3. Mark a change that users must act on with `!`: `feat(container)!: drop the containerXml option`.
4. Write the description in the imperative mood, start it with a lowercase letter, and leave out the final period and the issue number. Reference the issue in the PR body (`Fixes #123`).

`feat` and `!` raise the minor version, everything else the patch version.

Three labels change the release notes: `release:removed` and `release:deprecation` move the PR to a section of that name, `release:skip-changelog` leaves it out.

## Tests

`composer test` runs the unit tests with PHPUnit, then the fixtures in `tests/psalm` with [psalm/tester](https://github.com/psalm/psalm-tester). A fixture is a PHP file that says which errors and types Psalm has to find in it:

```php
<?php // The title says what Psalm has to do

// psalm-tester: requires symfony/http-foundation >=7

namespace InputBag\SomeCase;

use function Psalm\Testing\assertType;

assertType('null|string', $request->query->get('foo'));
$container->get('missing'); // error: ServiceNotFound "Service "missing" not found"
```

To add one, write `// error: ?` or `assertType('?', $value)` and let Psalm fill in the answers with `vendor/bin/psalm-tester bless <fixture>`. Check in the diff that they are what you expect.

Each directory of `tests/psalm` with a `psalm.xml` is a suite, for one configuration of the plugin. Run one of them, or one fixture, with `composer test:psalm -- <path>`.

Psalm analyzes all fixtures of a suite in one run, so what one declares or taints must not reach another:

* Give each fixture a namespace equal to its path, and each Twig template a directory of that path in `templates/`.
* The plugin looks up a method that a template calls by its name when it does not know the object, and all Twig extensions of a suite share one environment. That is why such names carry a number, as in `getIdStr12()` or `app34_escape`.
* A fixture that needs a run without the others goes into a suite of its own, such as `isolated`.

Some suites need more:

* `twig-extensions`, `twig-taint-handlers` and `twig-issues-in-templates` expect errors in `support/` or `templates/`, which belong to every fixture. Run them as a whole, or a single fixture with `--whole-suite`.
* In `twig-issues-in-templates`, an expected error is a comment in a template: `{# <?php // error: TaintedHtml ?> #}`.
* `twig-cached-templates` checks templates compiled by the installed Twig. `composer test:psalm` compiles them first. Before you run `vendor/bin/psalm-tester` itself, do it with `php tests/psalm/twig-cached-templates/compile.php`.

`tests/psalter` has the files that Psalter fixes: `X.php` becomes `X.fixed.php`, or stays as it is without one.
