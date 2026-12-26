<?php // A tainted property of an object held by a key of an array parameter is displayed with only the raw filter | ['admin' => $user, 'title' => ''] | data['admin'].name

namespace TwigArrayAttributes\TaintedPropertyObjectHeldKeyArrayParameter\AdminUserTitleDataAdminName2;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayParameter/AdminUserTitleDataAdminName2/index.html.twig', ['data' => ['admin' => $user, 'title' => '']]);
