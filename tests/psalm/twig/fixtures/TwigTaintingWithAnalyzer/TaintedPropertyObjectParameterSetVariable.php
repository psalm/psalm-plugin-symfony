<?php // A tainted property of an object parameter, set to a variable, is displayed with only the raw filter by an included template

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterSetVariable;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterSetVariable/index.html.twig', ['user' => $user]);
