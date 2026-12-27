<?php // A key is only a name, whatever characters it has

namespace ArrayKeys\KeyMayHaveAnyCharacter;

final class User { public string $name = ''; }
final class Title { public string $name = ''; }

$user = new User();
$user->name = untrusted();

// Neither an item of `t`, nor the attribute `b` of `a`
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data["t[]"].name|raw }}', ['data' => ['t[]' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data["a.b"].name|raw }}', ['data' => ['a.b' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data["a#b"].name|raw }}', ['data' => ['a#b' => $user]]);

// `t` and its items are not under the key `t[]`
echo twig()->render('{{ data["t[]"].name|raw }}', ['data' => ['t' => $user, 't[]' => new Title()]]);
echo twig()->render('{{ data["t[]"].name|raw }}', ['data' => ['t' => [$user], 't[]' => new Title()]]);
