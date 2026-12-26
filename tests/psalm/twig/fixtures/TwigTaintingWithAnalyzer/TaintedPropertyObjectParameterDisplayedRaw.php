<?php // A tainted property of an object parameter is displayed with only the raw filter through macros of two templates calling each other, called by the first

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterDisplayedRaw;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterDisplayedRaw/index.html.twig', ['user' => $user]);
