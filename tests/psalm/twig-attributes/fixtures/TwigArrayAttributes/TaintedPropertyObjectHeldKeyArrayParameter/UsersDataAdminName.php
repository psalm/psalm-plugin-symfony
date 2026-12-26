<?php // A tainted property of an object held by a key of an array parameter is displayed with only the raw filter | users() | data.admin.name

namespace TwigArrayAttributes\TaintedPropertyObjectHeldKeyArrayParameter\UsersDataAdminName;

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
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayParameter/UsersDataAdminName/index.html.twig', ['data' => users()]);
