<?php // A tainted property of an object parameter given to a macro of another template imported by name is displayed with only the raw filter by the macro

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroAnotherTemplate;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroAnotherTemplate/index.html.twig', ['user' => $user]);
