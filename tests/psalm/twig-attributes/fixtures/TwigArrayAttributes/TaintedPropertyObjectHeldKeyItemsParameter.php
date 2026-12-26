<?php // A tainted property of an object held by a key of the items of a parameter is displayed in a loop with only the raw filter

namespace TwigArrayAttributes\TaintedPropertyObjectHeldKeyItemsParameter;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyItemsParameter/index.html.twig', ['rows' => [['admin' => $user]]]);
