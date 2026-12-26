<?php // A tainted property of an object parameter given to a macro is displayed with only the raw filter by a macro of another template it calls

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterGivenMacroDisplayedRawFilterMacroAnother;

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
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterGivenMacroDisplayedRawFilterMacroAnother/index.html.twig', ['organization' => $organization]);
