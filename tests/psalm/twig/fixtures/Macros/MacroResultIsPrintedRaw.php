<?php // Twig does not escape what a macro gives, also when a variable or a condition gives it

namespace Macros\MacroResultIsPrintedRaw;

final class User
{
    public function __construct(public string $name)
    {
    }
}

$user = new User(untrusted());

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(value) %}<b>{{ value|raw }}</b>{% endmacro %}{% set shown = _self.show(untrusted) %}{{ shown }}', ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{% set shown = _self.show(user) %}{{ shown }}', ['user' => $user]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{% set shown = _self.show(user) %}{% set copy = shown %}{{ copy }}', ['user' => $user]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{% set shown = _self.show(user) %}{{ shown|default('') }}", ['user' => $user]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{{ user ? _self.show(user) : '' }}", ['user' => $user]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{% set shown = shown ? _self.show(user) : '' %}{{ shown }}", ['user' => $user, 'shown' => true]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}
    {% set shown = name %}{% if user %}{% set shown = _self.show(user) %}{% endif %}{% set copy = shown %}{{ copy }}
    TWIG, ['user' => $user, 'name' => 'literal']);

// A concatenation gives a string, which Twig escapes
echo twig()->render("{% macro show(person) %}<b>{{ person.name|raw }}</b>{% endmacro %}{{ _self.show(user) ~ '' }}", ['user' => $user]);

// Twig still escapes the other values that the variable can have
echo twig()->render('{% macro show(value) %}<b>{{ value }}</b>{% endmacro %}{% set shown = untrusted %}{{ shown }}{{ _self.show(untrusted) }}', ['untrusted' => untrusted()]);
echo twig()->render('{% macro show() %}<b>safe</b>{% endmacro %}{% set shown = shown ? _self.show() : untrusted %}{{ shown }}', ['untrusted' => untrusted(), 'shown' => true]);
echo twig()->render(<<<'TWIG'
    {% macro show() %}<b>safe</b>{% endmacro %}
    {% set shown = untrusted %}{% if user %}{% set shown = _self.show() %}{% endif %}{% set copy = shown %}{{ copy }}
    TWIG, ['untrusted' => untrusted(), 'user' => $user]);
