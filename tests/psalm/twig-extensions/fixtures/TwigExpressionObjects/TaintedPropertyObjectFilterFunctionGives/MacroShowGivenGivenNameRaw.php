<?php // A tainted property of an object a filter or a function gives is displayed with only the raw filter | {% macro show(given) %}{{ given.name|raw }}{% endmacro %}{{ _self.show(app_user()) }}

namespace TwigExpressionObjects\TaintedPropertyObjectFilterFunctionGives\MacroShowGivenGivenNameRaw;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectFilterFunctionGives/MacroShowGivenGivenNameRaw/index.html.twig', ['value' => 1]);
