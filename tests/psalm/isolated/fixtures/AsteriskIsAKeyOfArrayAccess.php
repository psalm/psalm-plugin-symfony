<?php // The key `*` of an object with ArrayAccess is a name as any other

namespace AsteriskIsAKeyOfArrayAccess;

/** @implements \ArrayAccess<string, string> */
abstract class Items implements \ArrayAccess
{
    /** @psalm-flow ($value) -> $this->$name */
    abstract public function set(string $name, string $value): void;

    /** @psalm-flow $this->$offset -> return */
    #[\Override]
    abstract public function offsetGet(mixed $offset): mixed;
}

// Not beside other fixtures: Psalm takes a property named `*` for any property of any ArrayAccess
function asterisk(Items $items): void
{
    $items->set('*', untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items["*"]|raw }}', ['items' => $items]);
}
