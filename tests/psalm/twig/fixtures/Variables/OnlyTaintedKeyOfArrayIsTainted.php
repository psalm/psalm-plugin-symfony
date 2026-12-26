<?php // The attribute of an array gives the taints of its key, not those of the other keys

namespace Variables\OnlyTaintedKeyOfArrayIsTainted;

$user = ['name' => untrusted(), 'id' => 'literal'];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ user.name|raw }}', ['user' => $user]);
echo twig()->render('{{ user.name }}', ['user' => $user]);
echo twig()->render("{{ user.id|raw }}{{ user['id']|raw }}", ['user' => $user]);

// The array is an item of a list
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (users|first).name|raw }}', ['users' => [$user]]);
echo twig()->render("{% set first = users|first %}{% set last = users|last %}{{ first.id|raw }}{{ last['id']|raw }}", ['users' => [rand() => $user]]);

// Another array has the same key
echo twig()->render('{% set name = untrusted.name %}{{ safe.name|raw }}', ['untrusted' => $user, 'safe' => ['name' => 'literal']]);
