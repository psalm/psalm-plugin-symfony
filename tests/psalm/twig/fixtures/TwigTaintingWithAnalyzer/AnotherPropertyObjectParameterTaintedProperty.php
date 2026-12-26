<?php // Another property of an object parameter with a tainted property is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\AnotherPropertyObjectParameterTaintedProperty;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
echo twig()->render('TwigTaintingWithAnalyzer/AnotherPropertyObjectParameterTaintedProperty/index.html.twig', ['user' => $user]);
