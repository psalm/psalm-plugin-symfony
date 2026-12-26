<?php // An array that a template builds gives the object of the key that is read, not those of its other keys

namespace ExpressionResults\ArrayGivesObjectOfKey;

// The name of a user is tainted, that of a group is not
final class User
{
    public string $name = '';
    public string $id = '';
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
$variables = ['user' => $user, 'group' => $group, 'groups' => [$group], 'text' => untrusted(), 'missing' => null];

// The key of a map or the position of a list
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ {o: user}.o.name|raw }}', $variables);
echo twig()->render('{{ {o: group}.o.name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set d = {o: user} %}{{ d.o.name|raw }}', $variables);
echo twig()->render('{% set d = {o: group, u: user} %}{{ d.o.name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set d = {o: {p: user}} %}{{ d.o.p.name|raw }}', $variables);
echo twig()->render('{% set d = {o: {p: group}} %}{{ d.o.p.name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ [group, user][1].name|raw }}', $variables);
echo twig()->render('{{ [group, user][0].name|raw }}', $variables);
echo twig()->render('{% for item in [group] %}{{ item.name|raw }}{% endfor %}', $variables);

// A key named like the property of the user is not that property
echo twig()->render('{% set o = {name: "a", u: text} %}{{ {name: "a", u: user}.name|raw }}', $variables);
echo twig()->render('{% for item in [{name: missing, u: user}] %}{{ item.name|raw }}{% endfor %}', $variables);
echo twig()->render('{% macro show(given) %}{{ given.name|raw }}{% endmacro %}{{ _self.show({name: "a", u: user}) }}', $variables);
echo twig()->render('{{ ({u: user}|merge({name: "a"})).name|raw }}', $variables);

// A key that is only known at runtime can be any key, and is a tainted value itself
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ {(text): user}.o.name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ {(user.name): 1}|keys|join|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ {a: {(user.name): 1}|keys}.a|join|raw }}', $variables);

// Merged arrays: the last one with the key gives the object
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set d = {}|merge({o: user}) %}{{ d.o.name|raw }}', $variables);
echo twig()->render('{% set d = {}|merge({o: user}) %}{{ d.o.id|raw }}', $variables);
echo twig()->render('{{ ({u: user}|merge({o: group})).o.name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ ({o: group}|merge({o: user})).o.name|raw }}', $variables);
echo twig()->render('{{ ({o: user}|merge({o: group})).o.name|raw }}', $variables);

// The objects of a merged or spread list get other positions, and leave the string keys alone
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ [...groups, user][2].name|raw }}', $variables);
echo twig()->render('{{ ({o: group}|merge([user])).o.name|raw }}', $variables);
