<?php // A tainted property of an object parameter is displayed with only the raw filter through macros of two templates calling each other, called by the second

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterDisplayedRawFilter;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterDisplayedRawFilter/index.html.twig', ['user' => $user]);
