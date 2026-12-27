<?php // A condition has the properties of the objects of its branches, not those of what it tests or of other objects

namespace ExpressionResults\ConditionGivesObjectOfItsBranches;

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
$variables = ['user' => $user, 'users' => [$user], 'group' => $group, 'title' => 'literal', 'missing' => null];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (users ? user : null).name|raw }}', $variables);
echo twig()->render('{{ (users ? user : null).id|raw }}', $variables);
echo twig()->render('{{ (user ? group : missing).name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set item = users ? user : null %}{{ item.name|raw }}', $variables);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (user ?: title).name|raw }}', $variables);
echo twig()->render('{{ (group ?: missing).name|raw }}', $variables);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (missing ?? user).name|raw }}', $variables);
echo twig()->render('{{ (missing ?? group).name|raw }}', $variables);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (missing|default(user)).name|raw }}', $variables);
echo twig()->render('{{ (missing|default(group)).name|raw }}', $variables);

// Both together, given to a macro
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(given) %}{{ given.name|raw }}{% endmacro %}{{ _self.show((missing ?: user)|default(group)) }}', $variables);
echo twig()->render('{% macro show(given) %}{{ given.name|raw }}{% endmacro %}{{ _self.show((missing ?: group)|default(group)) }}', $variables);
