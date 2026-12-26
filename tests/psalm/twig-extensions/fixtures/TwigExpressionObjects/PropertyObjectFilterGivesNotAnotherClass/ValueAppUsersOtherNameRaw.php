<?php // A property of an object a filter gives is not that of another class | {{ (value|app_users).other.name|raw }}

namespace TwigExpressionObjects\PropertyObjectFilterGivesNotAnotherClass\ValueAppUsersOtherNameRaw;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

echo twig()->render('TwigExpressionObjects/PropertyObjectFilterGivesNotAnotherClass/ValueAppUsersOtherNameRaw/index.html.twig', ['value' => 1]);
