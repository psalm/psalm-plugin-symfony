<?php // A tainted property of an object parameter given to a macro beyond its parameters is displayed with only the raw filter by the macro

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroBeyond;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroBeyond/index.html.twig', ['user' => $user]);
