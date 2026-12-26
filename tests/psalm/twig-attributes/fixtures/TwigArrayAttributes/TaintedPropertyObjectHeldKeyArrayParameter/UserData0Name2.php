<?php // A tainted property of an object held by a key of an array parameter is displayed with only the raw filter | [$user] | data[0].name

namespace TwigArrayAttributes\TaintedPropertyObjectHeldKeyArrayParameter\UserData0Name2;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayParameter/UserData0Name2/index.html.twig', ['data' => [$user]]);
