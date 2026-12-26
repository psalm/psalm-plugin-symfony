<?php // A chain of attributes gives what its last object gives, however long it is and whatever it goes through

namespace AttributeChains\LongChainIsFollowedToItsEnd;

final class User { public string $name = ''; public string $id = ''; }
final class Title { public string $name = ''; }

final class A { public B $b; }
final class B { public C $c; }
final class C { public D $d; }
final class D
{
    public User $user;
    public Title $title;
    public ?D $next = null;
}

$user = new User();
$user->name = untrusted();
$value = new A();

// Read at once
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ value.b.c.d.user.name|raw }}', ['value' => $value]);
echo twig()->render('{{ value.b.c.d.title.name|raw }}', ['value' => $value]); // of another class
echo twig()->render('{{ value.b.c.d.user.id|raw }}', ['value' => $value]);
echo twig()->render('{{ value.b.c.d.user.name }}', ['value' => $value]);

// Through the same class again and again
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ value.b.c.d.next.next.next.next.next.next.next.user.name|raw }}', ['value' => $value]);
echo twig()->render('{{ value.b.c.d.next.next.next.next.next.next.next.title.name|raw }}', ['value' => $value]);

// Through a variable, which holds the last object or one before it
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set given = value.b.c.d.user %}{{ given.name|raw }}', ['value' => $value]);
echo twig()->render('{% set given = value.b.c.d.title %}{{ given.name|raw }}', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set given = value.b.c %}{{ given.d.user.name|raw }}', ['value' => $value]);
echo twig()->render('{% set given = value.b.c %}{{ given.d.title.name|raw }}', ['value' => $value]);

// Through an included template, which is given the object or reads the variable
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {given: value.b.c.d.user} only %}', ['value' => $value], ['part' => '{{ given.name|raw }}']);
echo twig()->render('{% include "part" with {given: value.b.c.d.title} only %}', ['value' => $value], ['part' => '{{ given.name|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set given = value.b.c.d.user %}{% include "part" %}', ['value' => $value], ['part' => '{{ given.name|raw }}']);
echo twig()->render('{% set given = value.b.c.d.title %}{% include "part" %}', ['value' => $value], ['part' => '{{ given.name|raw }}']);

// Through a macro, and through a macro that it calls
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(given) %}{{ given.user.name|raw }}{% endmacro %}{{ _self.show(value.b.c.d) }}', ['value' => $value]);
echo twig()->render('{% macro show(given) %}{{ given.title.name|raw }}{% endmacro %}{{ _self.show(value.b.c.d) }}', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(given) %}{{ _self.name(given.d) }}{% endmacro %}{% macro name(given) %}{{ given.user.name|raw }}{% endmacro %}{{ _self.show(value.b.c) }}', ['value' => $value]);
echo twig()->render('{% macro show(given) %}{{ _self.name(given.d) }}{% endmacro %}{% macro name(given) %}{{ given.title.name|raw }}{% endmacro %}{{ _self.show(value.b.c) }}', ['value' => $value]);
