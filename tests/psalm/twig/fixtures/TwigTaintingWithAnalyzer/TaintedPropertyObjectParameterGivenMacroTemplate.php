<?php // A tainted property of an object parameter given to a macro of the template imported as a variable is displayed with only the raw filter by the macro

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroTemplate;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroTemplate/index.html.twig', ['user' => $user]);
