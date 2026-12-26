<?php // An included template and a macro read the properties of the objects that they are given, not those of others

namespace ExpressionResults\IncludeAndMacroGetGivenObjects;

// The name of a user is tainted, that of a group is not
final class User
{
    public string $name = '';
}

final class Group
{
    public string $name = '';
    public ?User $owner = null;
}

$user = new User();
$user->name = untrusted();
$group = new Group();
$group->owner = $user;
$variables = ['user' => $user, 'users' => [$user], 'group' => $group, 'data' => ['given' => $user], 'title' => 'literal', 'missing' => null];

// The result of a filter
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {given: users|first} only %}', $variables, ['part' => '{{ given.name|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(given) %}{{ given.name|raw }}{% endmacro %}{{ _self.show(users|first) }}', $variables);

// An array of the template
echo twig()->render('{% include "part" with {given: {name: "a"}} only %}', $variables, ['part' => '{{ given.name|raw }}']);
echo twig()->render('{% macro show(given) %}{{ given.v.name|raw }}{% endmacro %}{{ _self.show({v: group}) }}', $variables);

// All variables in one array
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with data only %}', $variables, ['part' => '{{ given.name|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with data|merge({other: 1}) only %}', $variables, ['part' => '{{ given.name|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {given: group}|merge({given: user}) only %}', $variables, ['part' => '{{ given.name|raw }}']);
echo twig()->render('{% include "part" with {given: user}|merge({given: group}) only %}', $variables, ['part' => '{{ given.name|raw }}']);

// A variable whose name is only known at runtime can be any variable
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {(title): user} only %}', $variables, ['part' => '{{ given.name|raw }}']);
echo twig()->render('{% include "part" with {(missing): group} only %}', $variables, ['part' => '{{ given.name|raw }}']);
