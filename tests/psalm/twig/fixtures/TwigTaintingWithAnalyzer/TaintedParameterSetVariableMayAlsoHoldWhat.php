<?php // A tainted parameter set to a variable that may also hold what a macro gives is not displayed with autoescaping on

namespace TwigTaintingWithAnalyzer\TaintedParameterSetVariableMayAlsoHoldWhat;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterSetVariableMayAlsoHoldWhat/index.html.twig', ['user' => $user, 'name' => $_GET['name'], 'shown' => (bool) $_GET['shown']]);
