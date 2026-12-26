<?php // A tainted property of an object held by a property of an object parameter, given to an included template with `with`, is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectHeldPropertyObjectParameterGiven;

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
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectHeldPropertyObjectParameterGiven/index.html.twig', ['organization' => $organization]);
