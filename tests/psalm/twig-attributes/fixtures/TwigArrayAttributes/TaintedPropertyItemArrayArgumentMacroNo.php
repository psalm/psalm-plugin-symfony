<?php // A tainted property of an item of an array argument a macro has no parameter for is displayed in a loop with only the raw filter

namespace TwigArrayAttributes\TaintedPropertyItemArrayArgumentMacroNo;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @return array<string, User> */
function users(): array { return ['admin' => new User()]; }

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyItemArrayArgumentMacroNo/index.html.twig', ['users' => [$user], 'title' => 'safe']);
