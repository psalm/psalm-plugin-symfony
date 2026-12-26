<?php // A template can call a macro in each way that Twig imports it

namespace Macros\ImportedMacroIsFollowed;

final class User
{
    public function __construct(public string $name)
    {
    }
}

$user = new User(untrusted());

// A macro of the template itself
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% import _self as m %}{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{{ m.show(user) }}', ['user' => $user]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% from _self import show %}{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{{ show(user) }}', ['user' => $user]);

// A macro of another template
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% import "macros" as m %}{{ m.show(user) }}', ['user' => $user], ['macros' => '{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% from "macros" import show as display %}{{ display(user) }}', ['user' => $user], ['macros' => '{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}']);
