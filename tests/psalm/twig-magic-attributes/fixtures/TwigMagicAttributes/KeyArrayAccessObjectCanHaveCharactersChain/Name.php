<?php // The key of an ArrayAccess object can have the characters of a chain of attributes | name()

namespace TwigMagicAttributes\KeyArrayAccessObjectCanHaveCharactersChain\Name;

/**
 * @psalm-api
 * @implements \ArrayAccess<string, string>
 */
abstract class Items implements \ArrayAccess
{
    /** @psalm-flow ($value) -> $this->$name */
    abstract public function set(string $name, string $value): void;

    /** @psalm-flow $this->$offset -> return */
    #[\Override]
    abstract public function offsetGet(mixed $offset): mixed;
}

/** @psalm-suppress InvalidReturnType */
function items(): Items {}

$items = items();
$items->set('name()', untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/KeyArrayAccessObjectCanHaveCharactersChain/Name/index.html.twig', ['items' => $items]);
