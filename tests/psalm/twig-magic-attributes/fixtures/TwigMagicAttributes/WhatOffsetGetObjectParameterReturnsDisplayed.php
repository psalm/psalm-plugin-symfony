<?php // What the offsetGet of an object parameter returns is displayed with only the raw filter

namespace TwigMagicAttributes\WhatOffsetGetObjectParameterReturnsDisplayed;

/**
 * @psalm-api
 * @implements \ArrayAccess<string, string>
 */
final class Items implements \ArrayAccess
{
    private string $value = '';

    #[\Override]
    public function offsetExists(mixed $offset): bool
    {
        return true;
    }

    #[\Override]
    public function offsetGet(mixed $offset): mixed
    {
        return $this->value;
    }

    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->value = $value;
    }

    #[\Override]
    public function offsetUnset(mixed $offset): void
    {
    }

    public function set(string $value): void
    {
        $this->value = $value;
    }
}

$items = new Items();
$items->set(untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/WhatOffsetGetObjectParameterReturnsDisplayed/index.html.twig', ['items' => $items]);
