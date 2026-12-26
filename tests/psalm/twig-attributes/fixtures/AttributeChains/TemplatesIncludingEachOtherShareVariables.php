<?php // Templates that include each other read the variables of both

namespace AttributeChains\TemplatesIncludingEachOtherShareVariables;

final class User { public string $name = ''; }

$user = new User();
$user->name = untrusted();

// `list` is given no user
echo twig()->render('list', [], ['list' => '{{ user.name|raw }}{% include "item" %}', 'item' => '{% include "list" %}']);

// `item` does not read the user itself, but gives it to `list`
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('item', ['user' => $user], ['list' => '{{ user.name|raw }}{% include "item" %}', 'item' => '{% include "list" %}']);

// The same after `list`, whose variables are looked for first
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "list" only %}{% include "item" with {user: user} only %}', ['user' => $user], ['list' => '{{ user.name|raw }}{% include "item" %}', 'item' => '{% include "list" %}']);
