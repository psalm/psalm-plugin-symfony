<?php // A tainted property of an object parameter given to a macro is not displayed by the macro reading another property

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroNotDisplayed;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroNotDisplayed/index.html.twig', ['user' => $user]);
