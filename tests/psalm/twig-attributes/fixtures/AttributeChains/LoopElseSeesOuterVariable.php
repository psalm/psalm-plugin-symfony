<?php // In the else branch of a loop, a variable named like that of the loop is the one from before the loop

namespace AttributeChains\LoopElseSeesOuterVariable;

final class User { public string $name = ''; }
final class Title { public string $name = ''; }

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set item = user %}{% for item in items %}{{ item }}{% else %}{{ item.name|raw }}{% endfor %}', ['user' => $user, 'items' => ['safe']]);
echo twig()->render('{% set item = title %}{% for item in users %}{% else %}{{ item.name|raw }}{% endfor %}', ['title' => new Title(), 'users' => [$user]]);
