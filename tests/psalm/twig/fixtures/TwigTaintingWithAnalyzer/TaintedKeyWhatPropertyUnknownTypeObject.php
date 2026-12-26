<?php // A tainted key of what a property of an unknown type of an object parameter holds is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedKeyWhatPropertyUnknownTypeObject;

/** @psalm-api */
final class Organization
{
    public mixed $extra = null;
}

$organization = new Organization();
$organization->extra = ['name' => $_GET['untrusted']];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedKeyWhatPropertyUnknownTypeObject/index.html.twig', ['organization' => $organization]);
