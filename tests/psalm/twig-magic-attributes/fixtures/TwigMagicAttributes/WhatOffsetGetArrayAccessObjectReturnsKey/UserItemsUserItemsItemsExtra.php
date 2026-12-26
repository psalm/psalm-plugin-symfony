<?php // What the offsetGet of an ArrayAccess object returns for a key is displayed | UserItems | UserItems | items['extra']

namespace TwigMagicAttributes\WhatOffsetGetArrayAccessObjectReturnsKey\UserItemsUserItemsItemsExtra;

/**
 * @psalm-api
 * @extends \ArrayAccess<string, string>
 */
interface Items extends \ArrayAccess
{
}

/** @psalm-api */
final class UserItems implements Items
{
    private string $value = '';

    public string $title = '';

    public function set(string $value): void
    {
        $this->value = $value;
        $this->title = $value;
    }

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
    }

    #[\Override]
    public function offsetUnset(mixed $offset): void
    {
    }
}

/** @psalm-api */
final class Page
{
    public string $title = '';

    public function getExtra(): string
    {
        return $this->title;
    }
}

$user = new UserItems();
$user->set(untrusted());
$page = new Page();
$page->title = untrusted();

/** @param UserItems $items */
function show(UserItems $items, string $name): void
{
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('TwigMagicAttributes/WhatOffsetGetArrayAccessObjectReturnsKey/UserItemsUserItemsItemsExtra/index.html.twig', ['items' => $items, 'name' => $name]);
}

show($user, 'title');
