<?php // The variables that `with` and `embed` set are there inside of them only, and hide all others if they say `only`

namespace ExpressionResults\VariablesOfWithAndEmbedAreInsideOnly;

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
$variables = ['user' => $user, 'group' => $group, 'text' => untrusted()];

// Inside
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% with {given: user} %}{{ given.name|raw }}{% endwith %}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% with {given: text} %}{{ given|raw }}{% endwith %}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% with {given: user} %}{% include "part" %}{% endwith %}', $variables, ['part' => '{{ given.name|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% embed "block" with {given: user} %}{% block body %}{{ given.name|raw }}{% endblock %}{% endembed %}', $variables, ['block' => '{% block body %}{% endblock %}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% embed "block" with {given: text} %}{% block body %}{{ given|raw }}{% endblock %}{% endembed %}', $variables, ['block' => '{% block body %}{% endblock %}']);

// Inside, they replace the outer ones of the same name. The items of a list have no names, so they replace none
echo twig()->render('{% set given = text %}{% with {given: group} %}{{ given.name|raw }}{% endwith %}', $variables);
echo twig()->render('{% with [user] %}{{ group.name|raw }}{% endwith %}', $variables);

// Inside, with `only`, the outer ones are gone
echo twig()->render('{% with { a: "safe" } only %}{{ user.name|raw }}{% endwith %}', $variables);
echo twig()->render('{% with { a: "safe" } only %}{{ text|raw }}{% endwith %}', $variables);
echo twig()->render('{% embed "block" with { a: "safe" } only %}{% block body %}{{ user.name|raw }}{% endblock %}{% endembed %}', $variables, ['block' => '{% block body %}{% endblock %}']);
echo twig()->render('{% embed "block" with { a: "safe" } only %}{% block body %}{{ text|raw }}{% endblock %}{% endembed %}', $variables, ['block' => '{% block body %}{% endblock %}']);

// Afterwards, the outer ones are back, and what was set inside is gone
echo twig()->render('{% set given = group %}{% with {given: user} %}{% endwith %}{{ given.name|raw }}', $variables);
echo twig()->render('{% with {other: user} %}{% set given = text %}{% endwith %}{{ given|raw }}', $variables);
