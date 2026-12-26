<?php // A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through a condition

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroDisplayedRawFilterMacroThrough;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroDisplayedRawFilterMacroThrough/index.html.twig', ['user' => $user]);
