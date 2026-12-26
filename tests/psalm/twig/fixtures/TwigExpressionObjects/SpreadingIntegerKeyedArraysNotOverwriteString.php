<?php // Spreading integer-keyed arrays does not overwrite string keys or with variables

namespace TwigExpressionObjects\SpreadingIntegerKeyedArraysNotOverwriteString;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-api */
final class SafeItem { public string $name = ''; }

echo twig()->render('TwigExpressionObjects/SpreadingIntegerKeyedArraysNotOverwriteString/SafeSafeMergeUserSafeNameRaw/index.html.twig', ['user' => $user, 'safe' => new SafeItem()]);
echo twig()->render('TwigExpressionObjects/SpreadingIntegerKeyedArraysNotOverwriteString/UserSafeNameRawEndwith/index.html.twig', ['user' => $user, 'safe' => new SafeItem()]);
