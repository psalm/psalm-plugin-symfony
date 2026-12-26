<?php // A tainted property of an object parameter given to a macro by several calls is displayed with only the raw filter by the macro

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroSeveral;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroSeveral/index.html.twig', ['user' => $user]);
