<?php // A tainted property of an object held by a key of an array parameter, set to a variable or included, is displayed with only the raw filter

namespace TwigArrayAttributes\TaintedPropertyObjectHeldKeyArrayParameterSet;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayParameterSet/SetGivenDataAdminGivenNameRaw/index.html.twig', ['data' => ['admin' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayParameterSet/SetGivenDataAdminGivenNameRaw2/index.html.twig', ['data' => ['admin' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayParameterSet/IncludePartHtmlTwigGivenData/index.html.twig', ['data' => ['admin' => $user]]);
