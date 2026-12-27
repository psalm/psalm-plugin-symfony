<?php // The varargs of a macro hold the arguments that it has no parameter for, each under its own key

namespace ArrayKeys\VarargsHoldArgumentsWithoutParameter;

final class User { public string $name = ''; }
final class Title { public string $name = ''; }

$user = new User();
$user->name = untrusted();
$variables = ['user' => $user, 'title' => new Title()];

// By position, counted from the first argument without a parameter
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(first) %}{{ varargs[0].name|raw }}{% endmacro %}{{ _self.show(title, user) }}', $variables);
echo twig()->render('{% macro show(first) %}{{ varargs[0].name|raw }}{% endmacro %}{{ _self.show(user, title) }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(first) %}{{ varargs[1].name|raw }}{% endmacro %}{{ _self.show(title, title, user) }}', $variables);
echo twig()->render('{% macro show(first) %}{{ varargs[0].name|raw }}{% endmacro %}{{ _self.show(title, title, user) }}', $variables);

// By a key only known when rendering, which may be any
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(first) %}{{ varargs[first].name|raw }}{% endmacro %}{{ _self.show(title, title, user) }}', $variables);

// By name
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(first) %}{{ varargs.extra.name|raw }}{% endmacro %}{{ _self.show(title, extra=user) }}', $variables);
echo twig()->render('{% macro show(first) %}{{ varargs.extra.name|raw }}{% endmacro %}{{ _self.show(title, extra=title, other=user) }}', $variables);

// From an unpacked array
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(first) %}{{ varargs[0].name|raw }}{% endmacro %}{{ _self.show(...[title, user]) }}', $variables);

// An array is one argument, whose items a loop gives
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(first) %}{% for item in varargs[0] %}{{ item.name|raw }}{% endfor %}{% endmacro %}{{ _self.show(title, users) }}', ['users' => [$user], 'title' => 'safe']);

// The parameter gets its own argument
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(first) %}{{ first.name|raw }}{% endmacro %}{{ _self.show(user, title) }}', $variables);
echo twig()->render('{% macro show(first) %}{{ first.name|raw }}{% endmacro %}{{ _self.show(title, user) }}', $variables);
