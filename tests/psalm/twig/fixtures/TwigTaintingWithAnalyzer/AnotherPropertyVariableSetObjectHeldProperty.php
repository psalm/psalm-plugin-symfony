<?php // Another property of a variable set to an object held by a property of an object parameter is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\AnotherPropertyVariableSetObjectHeldProperty;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

/** @psalm-api */
final class Organization
{
    public ?User $manager = null;
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
$organization = new Organization();
$organization->manager = $user;
echo twig()->render('TwigTaintingWithAnalyzer/AnotherPropertyVariableSetObjectHeldProperty/index.html.twig', ['organization' => $organization]);
