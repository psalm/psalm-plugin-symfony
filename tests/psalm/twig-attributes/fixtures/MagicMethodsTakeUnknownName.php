<?php // The magic methods of an object get the name of the attribute, which may be untrusted, and can return it

namespace MagicMethodsTakeUnknownName;

final class Bag
{
    public function __get(string $name): string { return 'No '.$name; }
    public function __isset(string $name): bool { return true; }
}

final class Calls
{
    public function __call(string $name, array $arguments): string { return 'No '.$name; }
}

/** @implements \ArrayAccess<string, string> */
final class Items implements \ArrayAccess
{
    public function offsetExists(mixed $offset): bool { return true; }
    public function offsetGet(mixed $offset): mixed { return 'No '.$offset; }
    public function offsetSet(mixed $offset, mixed $value): void {}
    public function offsetUnset(mixed $offset): void {}
}

final class Holder { public Bag $bag; }

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ attribute(object, name)|raw }}', ['object' => new Bag(), 'name' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ attribute(object, name)|raw }}', ['object' => new Calls(), 'name' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ attribute(object, name)|raw }}', ['object' => new Items(), 'name' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ object[name]|raw }}', ['object' => new Items(), 'name' => untrusted()]);

// Through an attribute, a macro or an included template
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ attribute(object.bag, name)|raw }}', ['object' => new Holder(), 'name' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(m, n) %}{{ attribute(m, n)|raw }}{% endmacro %}{{ _self.show(object, name) }}', ['object' => new Bag(), 'name' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {part: object} %}', ['object' => new Bag(), 'name' => untrusted()], ['part' => '{{ attribute(part, name)|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {part: object.bag} %}', ['object' => new Holder(), 'name' => untrusted()], ['part' => '{{ attribute(part, name)|raw }}']);

// The first attribute is escaped, and the call for the second one gets another name
echo twig()->render('{{ attribute(object, name) }}{{ object.title|raw }}', ['object' => new Bag(), 'name' => untrusted()]);
echo twig()->render('{{ attribute(object, name) }}{{ attribute(object, "title")|raw }}', ['object' => new Bag(), 'name' => untrusted()]);
echo twig()->render('{{ attribute(object, name) }}{% for n in ["a", "b"] %}{{ object.other|raw }}{% endfor %}', ['object' => new Bag(), 'name' => untrusted()]);

// An object without magic methods gives nothing of the name
final class Page { public string $title = 'literal'; }
echo twig()->render('{{ attribute(object, name)|raw }}', ['object' => new Page(), 'name' => untrusted()]);
