<?php // A tainted property of an object parameter given to a macro is not displayed with autoescaping on through a concatenation with what the macro gives

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroNot;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroNot/index.html.twig', ['user' => $user]);
