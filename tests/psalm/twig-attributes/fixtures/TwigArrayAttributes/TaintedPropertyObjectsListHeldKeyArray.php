<?php // A tainted property of the objects of a list held by a key of an array parameter is displayed in a loop with only the raw filter

namespace TwigArrayAttributes\TaintedPropertyObjectsListHeldKeyArray;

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
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectsListHeldKeyArray/DataUsers/index.html.twig', ['data' => ['users' => [$user]]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectsListHeldKeyArray/DataUsers2/index.html.twig', ['data' => ['users' => [$user]]]);
