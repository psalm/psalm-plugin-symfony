<?php // A tainted property of an object parameter given to a macro is displayed with only the raw filter by the macro through a variable set to what it gives

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroDisplayedRaw;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroDisplayedRaw/index.html.twig', ['user' => $user]);
