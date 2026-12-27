<?php // An offsetGet with a @psalm-flow gives the property that has the name of the key, and no other one

namespace ArrayAccess\FlowOfOffsetGetReadsNamedProperty;

trait Properties
{
    /** @psalm-flow ($value) -> $this->$name */
    abstract public function set(string $name, string $value): void;

    /** @psalm-flow $this->$offset -> return */
    abstract public function offsetGet(mixed $offset): mixed;
}

/** @implements \ArrayAccess<string, string> */
abstract class Items implements \ArrayAccess { use Properties; }

// A value under the key `*` would taint the other cases, so it is in isolated/, in AsteriskIsAKeyOfArrayAccess.php
function specialCharacters(Items $items): void
{
    $items->set('tags[]', untrusted());
    $items->set('name()', untrusted());
    $items->set('user.name', untrusted());
    $items->set('a#b{}', untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items["tags[]"]|raw }}', ['items' => $items]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items["name()"]|raw }}', ['items' => $items]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items["user.name"]|raw }}', ['items' => $items]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items["a#b{}"]|raw }}', ['items' => $items]);

    // Without the special characters it is another key, and `*` is not any key
    echo twig()->render('{{ items["tags"]|raw }}', ['items' => $items]);
    echo twig()->render('{{ items["name"]|raw }}', ['items' => $items]);
    echo twig()->render('{{ items["*"]|raw }}', ['items' => $items]);

    // PHP turns this key into an integer where it is the key of an array, which must not make it any key
    echo twig()->render('{{ object.0|raw }}', ['object' => $items]);
}

// A class of its own for each case, since the property is that of the class and not of the object
/** @implements \ArrayAccess<string, string> */
abstract class NumberedItems implements \ArrayAccess { use Properties; }

function number(NumberedItems $items): void
{
    $items->set('0', untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $items]);
}

/** @implements \ArrayAccess<string, string> */
abstract class ItemsOfUnknownNames implements \ArrayAccess { use Properties; }

function unknownName(ItemsOfUnknownNames $items, string $unknownName): void
{
    $items->set($unknownName, untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $items]);
}
