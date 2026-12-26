<?php // Another key of an ArrayAccess object than the one with the characters of a chain of attributes is displayed | name() | name

namespace TwigMagicAttributes\AnotherKeyArrayAccessObjectThanCharacters\NameName;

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
echo twig()->render('TwigMagicAttributes/AnotherKeyArrayAccessObjectThanCharacters/NameName/index.html.twig', ['items' => $items]);
