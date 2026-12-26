<?php // A variable of a with is not set after it, and takes back its value

namespace TwigExpressionObjects\VariableNotSetAfterTakesBackValue;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-api */
final class Title { public string $name = ''; public ?User $owner = null; }
$clean = new Title();
$clean->owner = $user;
echo twig()->render('TwigExpressionObjects/VariableNotSetAfterTakesBackValue/SetGivenCleanGivenUserEndwith/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/VariableNotSetAfterTakesBackValue/OtherUserSetGivenTEndwithGiven/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/VariableNotSetAfterTakesBackValue/SetGivenTGivenCleanGivenName/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
