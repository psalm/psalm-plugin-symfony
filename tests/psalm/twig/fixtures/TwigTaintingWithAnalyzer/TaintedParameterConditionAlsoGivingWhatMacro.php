<?php // A tainted parameter in a condition also giving what a macro gives is not displayed with autoescaping on through a variable set to it

namespace TwigTaintingWithAnalyzer\TaintedParameterConditionAlsoGivingWhatMacro;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterConditionAlsoGivingWhatMacro/index.html.twig', ['user' => $user, 'name' => $_GET['name'], 'shown' => (bool) $_GET['shown']]);
