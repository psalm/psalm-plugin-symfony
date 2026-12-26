<?php // A PHP builtin filter from a library returning a scalar does not give an object of any class

namespace TwigExpressionObjects\PHPBuiltinFilterLibraryReturningScalarNotGive;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

echo twig()->render('TwigExpressionObjects/PHPBuiltinFilterLibraryReturningScalarNotGive/index.html.twig', ['value' => 'safe']);
