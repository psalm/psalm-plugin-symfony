<?php // A tainted property of an object a filter or a function gives is displayed with only the raw filter | {{ app_user().name|raw }}

namespace TwigExpressionObjects\TaintedPropertyObjectFilterFunctionGives\AppUserNameRaw;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectFilterFunctionGives/AppUserNameRaw/index.html.twig', ['value' => 1]);
