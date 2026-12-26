<?php // A tainted property of an object parameter of the twig template is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterTwigTemplate;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterTwigTemplate/index.html.twig', ['user' => $user]);
