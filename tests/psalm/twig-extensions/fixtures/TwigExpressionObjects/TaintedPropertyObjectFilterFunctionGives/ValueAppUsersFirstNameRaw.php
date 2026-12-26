<?php // A tainted property of an object a filter or a function gives is displayed with only the raw filter | {{ (value|app_users).first.name|raw }}

namespace TwigExpressionObjects\TaintedPropertyObjectFilterFunctionGives\ValueAppUsersFirstNameRaw;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectFilterFunctionGives/ValueAppUsersFirstNameRaw/index.html.twig', ['value' => 1]);
