<?php // A tainted property of a property of an object parameter is displayed with only the raw filter through macros of two templates calling each other with other properties

namespace TwigTaintingWithAnalyzer\TaintedPropertyPropertyObjectParameter;

/** @psalm-api */
final class User
{
    public string $name = '';
    public ?User $child = null;
    public ?User $next = null;
}

$child = new User();
$child->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
$user = new User();
$user->child = $child;
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyPropertyObjectParameter/index.html.twig', ['user' => $user]);
