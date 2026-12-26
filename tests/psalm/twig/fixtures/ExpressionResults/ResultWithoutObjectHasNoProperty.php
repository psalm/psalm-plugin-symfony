<?php // A string, a number or a range has no property, even if a variable of the template holds an object with a tainted one

namespace ExpressionResults\ResultWithoutObjectHasNoProperty;

final class User
{
    public string $name = '';
}

$user = new User();
$user->name = untrusted();
$variables = ['user' => $user, 'users' => [$user], 'title' => 'literal'];

echo twig()->render('{% set item = title|upper %}{{ item.name|raw }}', $variables);
echo twig()->render('{% set item = title ~ "a" %}{{ item.name|raw }}', $variables);
echo twig()->render('{% set item = users|length %}{{ item.name|raw }}', $variables);
echo twig()->render('{% set d = {o: 1, p: title ~ 2} %}{{ d.o.name|raw }}', $variables);
echo twig()->render('{% for item in 1..3 %}{{ item.name|raw }}{% endfor %}', $variables);
