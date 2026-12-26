<?php // A macro reads the attributes of the objects it is given

namespace Macros\MacroReadsAttributesOfObject;

final class User
{
    public string $id = 'literal';

    public function __construct(public string $name)
    {
    }
}

final class Organization
{
    /** @param list<User> $users */
    public function __construct(public ?User $manager, private array $users)
    {
    }

    /** @return list<User> */
    public function getUsers(): array
    {
        return $this->users;
    }
}

$user = new User(untrusted());
$organization = new Organization($user, [$user]);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{{ _self.show(user) }}', ['user' => $user]);
echo twig()->render('{% macro show(person) %}<b>{{ person.name }}</b>{% endmacro %}{{ _self.show(user) }}', ['user' => $user]);
echo twig()->render('{% macro show(person) %}<b>{{ person.id|raw }}</b>{% endmacro %}{{ _self.show(user) }}<p>{{ user.name }}</p>', ['user' => $user]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(user) %}<b>{{ user.name|raw }}</b>{% endmacro %}{{ _self.show(user) }}', ['user' => $user]);

// One of several calls gives the tainted value
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro field(label, value) %}{{ label }}: {{ value|raw }}{% endmacro %}
    {{ _self.field('id', user.id) }}
    {{ _self.field('name', user.name) }}
    TWIG, ['user' => $user]);

// The object is an argument without a parameter, or an item of an unpacked list
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro show() %}{% for person in varargs %}<b>{{ person.name|raw }}</b>{% endfor %}{% endmacro %}
    {{ _self.show(user) }}
    TWIG, ['user' => $user]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{{ _self.show(...[user]) }}', ['user' => $user]);

// The macro gets the object from the attribute of another one, or from a list
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro show(organization) %}{% set manager = organization.manager %}<b>{{ manager.name|raw }}</b>{% endmacro %}
    {{ _self.show(organization) }}
    TWIG, ['organization' => $organization]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro list(users) %}{% for u in users %}<li>{{ u.name|raw }}</li>{% endfor %}{% endmacro %}
    <ul>{{ _self.list(organization.users) }}</ul>
    TWIG, ['organization' => $organization]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro list(organization) %}{% for u in organization.users %}<li>{{ u.name|raw }}</li>{% endfor %}{% endmacro %}
    <ul>{{ _self.list(organization) }}</ul>
    TWIG, ['organization' => $organization]);
