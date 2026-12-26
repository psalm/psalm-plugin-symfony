<?php // The property of a numeric name that the flow of a magic method of an object parameter reads is displayed | $items->set(unknownName(), untrusted()) | $items

namespace TwigMagicAttributes\PropertyNumericNameFlowMagicMethodObject\ItemsSetUnknownNameUntrusted;

/** @psalm-api */
abstract class Record
{
    /** @psalm-flow ($value) -> $this->$name */
    abstract public function set(string $name, string $value): void;

    /** @psalm-flow $this->$name -> return */
    abstract public function __get(string $name): string;

    abstract public function __isset(string $name): bool;
}

/** @psalm-api */
abstract class ChildRecord extends Record
{
}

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
function record(): Record {}

/** @psalm-suppress InvalidReturnType */
function child(): ChildRecord {}

/** @psalm-suppress InvalidReturnType */
function items(): Items {}

/** @psalm-suppress InvalidReturnType */
function unknownName(): string {}

$record = record();
$child = child();
$items = items();
$items->set(unknownName(), untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/PropertyNumericNameFlowMagicMethodObject/ItemsSetUnknownNameUntrusted/index.html.twig', ['object' => $items]);
