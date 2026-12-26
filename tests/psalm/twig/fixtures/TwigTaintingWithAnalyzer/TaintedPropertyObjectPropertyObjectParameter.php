<?php // A tainted property of an object a property of an object parameter holds is displayed with only the raw filter by a macro calling itself

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectPropertyObjectParameter;

/** @psalm-api */
final class User
{
    public string $name = '';
    public ?User $manager = null;
}

$manager = new User();
$manager->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
$user = new User();
$user->manager = $manager;
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectPropertyObjectParameter/index.html.twig', ['user' => $user]);
