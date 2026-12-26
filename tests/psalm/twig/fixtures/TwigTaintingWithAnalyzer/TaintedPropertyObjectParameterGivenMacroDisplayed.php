<?php // A tainted property of an object parameter given to a macro is displayed escaped by the macro

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroDisplayed;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroDisplayed/index.html.twig', ['user' => $user]);
