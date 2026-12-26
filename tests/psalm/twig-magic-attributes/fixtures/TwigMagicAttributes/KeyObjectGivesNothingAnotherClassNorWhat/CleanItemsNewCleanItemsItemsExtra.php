<?php // A key of an object gives nothing of another class, nor what the object does not give for a key | CleanItems | new CleanItems() | items.extra

namespace TwigMagicAttributes\KeyObjectGivesNothingAnotherClassNorWhat\CleanItemsNewCleanItemsItemsExtra;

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

/**
 * @psalm-api
 * @implements \ArrayAccess<string, string>
 */
final class CleanItems implements \ArrayAccess
{
    #[\Override]
    public function offsetExists(mixed $offset): bool
    {
        return true;
    }

    #[\Override]
    public function offsetGet(mixed $offset): mixed
    {
        return 'literal';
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

/** @param CleanItems $items */
function show(CleanItems $items, string $name): void
{
    echo twig()->render('TwigMagicAttributes/KeyObjectGivesNothingAnotherClassNorWhat/CleanItemsNewCleanItemsItemsExtra/index.html.twig', ['items' => $items, 'name' => $name]);
}

show(new CleanItems(), 'title');
