<?php // A tainted property of an object parameter is displayed with only the raw filter through macros of two templates calling each other, called by the template of the first

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterDisplayedRawFilterThrough;

/** @psalm-api */
final class User
{
    public string $name = '';
    public ?User $child = null;
    public ?User $next = null;
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterDisplayedRawFilterThrough/index.html.twig', ['user' => $user]);
