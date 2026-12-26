<?php // A tainted property of an object parameter of the twig template is displayed with autoescaping on

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterTwigTemplateDisplayed;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterTwigTemplateDisplayed/index.html.twig', ['user' => $user]);
