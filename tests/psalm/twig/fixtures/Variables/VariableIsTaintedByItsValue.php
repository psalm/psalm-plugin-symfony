<?php // A variable that a template sets is tainted by the value it can have

namespace Variables\VariableIsTaintedByItsValue;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set value = untrusted %}{% set copy = value %}{{ copy|raw }}', ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{% set greeting = 'Hello ' ~ untrusted %}{{ greeting|raw }}", ['untrusted' => untrusted()]);

// The body of a condition may not run, so the variable can still have its first value
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(
    "{% set value = untrusted %}{% if condition %}{% set value = 'literal' %}{% endif %}{{ value|raw }}",
    ['untrusted' => untrusted(), 'condition' => true],
);
echo twig()->render("{% set value = untrusted %}{% set value = 'literal' %}{{ value|raw }}", ['untrusted' => untrusted()]);
