<?php // A tainted property of an object held by a key of an array parameter is displayed with only the raw filter | ['admin' => $user, 'title' => ''] | data['ad' ~ 'min'].name

namespace TwigArrayAttributes\TaintedPropertyObjectHeldKeyArrayParameter\AdminUserTitleDataAdMinName3;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayParameter/AdminUserTitleDataAdMinName3/index.html.twig', ['data' => ['admin' => $user, 'title' => '']]);
