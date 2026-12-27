<?php // A macro prints what the macros it calls print, also when they call each other in a circle

namespace Macros\MacrosCallEachOther;

final class User
{
    public string $id = 'literal';

    public function __construct(public string $name)
    {
    }
}

final class Organization
{
    public function __construct(public User $manager)
    {
    }
}

$user = new User(untrusted());
$organization = new Organization($user);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
    {% macro outer(organization) %}{{ _self.show(organization.manager) }}{% endmacro %}
    {{ _self.outer(organization) }}
    TWIG, ['organization' => $organization]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% import "macros" as m %}{{ m.outer(organization) }}', ['organization' => $organization], [
    'macros' => '{% import "leaves" as leaves %}{% macro outer(organization) %}{{ leaves.show(organization.manager) }}{% endmacro %}',
    'leaves' => '{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}',
]);

// A macro calls itself. Only the name of the manager is tainted, which the second call prints
final class Employee
{
    public string $name = 'literal';

    public function __construct(public User $manager)
    {
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro chain(person) %}<b>{{ person.name|raw }}</b>{% if person.manager %}{{ _self.chain(person.manager) }}{% endif %}{% endmacro %}
    {{ _self.chain(employee) }}
    TWIG, ['employee' => new Employee($user)]);

// Macros of two templates call each other, and one of these templates is rendered
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('main', ['user' => $user], [
    'main' => <<<'TWIG'
        {% import 'b' as b %}
        {% macro outer(p) %}{{ b.middle(p) }}{% endmacro %}
        {% macro leaf(p) %}{{ p.name|raw }}{% endmacro %}
        {{ _self.outer(user) }}
        TWIG,
    'b' => '{% import "main" as a %}{% macro middle(p) %}{{ a.leaf(p) }}{% endmacro %}{% macro unused(p) %}{{ p.id }}{% endmacro %}',
]);
// Another template is rendered
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% import "b" as b %}{{ b.middle(user) }}', ['user' => $user], [
    'b' => '{% import "a" as a %}{% macro middle(p) %}{{ a.leaf(p) }}{% endmacro %}{% macro unused(p) %}{{ p.id }}{% endmacro %}',
    'a' => <<<'TWIG'
        {% import 'b' as b %}
        {% macro outer(p) %}{{ b.middle(p) }}{% endmacro %}
        {% macro leaf(p) %}{{ p.name|raw }}{% endmacro %}
        {{ _self.outer(user) }}
        TWIG,
]);

// Each macro gives the other one another attribute of its object. Only the last object has a tainted name
final class Page
{
    public function __construct(public User $child)
    {
    }
}

final class Chapter
{
    public string $name = 'literal';

    public function __construct(public Page $next)
    {
    }
}

$page = new Page($user);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% import "a" as a %}{{ a.a(chapter) }}', ['chapter' => new Chapter($page)], [
    'a' => '{% import "b" as b %}{% macro a(p) %}{{ p.name|raw }}{{ b.b(p.next) }}{% endmacro %}',
    'b' => '{% import "a" as a %}{% macro b(p) %}{{ a.a(p.child) }}{% endmacro %}',
]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% import "b" as b %}{{ b.b(page) }}', ['page' => $page], [
    'b' => '{% import "a" as a %}{% macro b(p) %}{{ a.a(p.child) }}{% endmacro %}',
    'a' => '{% import "b" as b %}{% macro a(p) %}{{ p.name|raw }}{{ b.b(p.next) }}{% endmacro %}',
]);

// Macros of three templates call each other
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('main', ['user' => $user], [
    'main' => <<<'TWIG'
        {% import 'b' as b %}
        {% macro first(p) %}{{ b.second(p) }}{% endmacro %}
        {% macro leaf(p) %}{{ p.name|raw }}{% endmacro %}
        {{ _self.first(user) }}
        TWIG,
    'b' => '{% import "c" as c %}{% macro second(p) %}{{ c.third(p) }}{% endmacro %}',
    'c' => '{% import "main" as a %}{% macro third(p) %}{{ a.leaf(p) }}{% endmacro %}',
]);
