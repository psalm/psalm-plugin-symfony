<?php // An attribute and a key of an ArrayAccess object give what its offsetGet returns

namespace ArrayAccess\OffsetGetGivesAttributesAndKeys;

/** @extends \ArrayAccess<string, string> */
interface Items extends \ArrayAccess {}

final class UserItems implements Items
{
    private string $value = '';
    public function set(string $value): void { $this->value = $value; }
    public function offsetExists(mixed $offset): bool { return true; }
    public function offsetGet(mixed $offset): mixed { return $this->value; }
    public function offsetSet(mixed $offset, mixed $value): void {}
    public function offsetUnset(mixed $offset): void {}
}

(new UserItems())->set(untrusted());

/** @param \ArrayAccess<string, string> $anyItems */
function show(UserItems $userItems, Items $items, \ArrayAccess $anyItems, string $name): void
{
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items.extra|raw }}', ['items' => $userItems]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items["extra"]|raw }}', ['items' => $userItems]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items[name]|raw }}', ['items' => $userItems, 'name' => $name]);

    // Through an interface that the class implements
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items.extra|raw }}', ['items' => $items]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items["extra"]|raw }}', ['items' => $items]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items[name]|raw }}', ['items' => $items, 'name' => $name]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ attribute(items, name)|raw }}', ['items' => $items, 'name' => $name]);

    // Through the interface of PHP, which this class implements as many others do
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items.extra|raw }}', ['items' => $anyItems]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items["extra"]|raw }}', ['items' => $anyItems]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items[name]|raw }}', ['items' => $anyItems, 'name' => $name]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ attribute(items, name)|raw }}', ['items' => $anyItems, 'name' => $name]);
}

// Only the subclass is an ArrayAccess, but has the offsetGet of its parent
class Store
{
    public function offsetGet(mixed $offset): string { return untrusted(); }
}

/** @implements \ArrayAccess<string, string> */
abstract class ArrayStore extends Store implements \ArrayAccess {}

function showStore(Store $store): void
{
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ value.other|raw }}', ['value' => $store]);
}

/** @implements \ArrayAccess<string, string> */
abstract class CleanItems implements \ArrayAccess
{
    public function offsetGet(mixed $offset): mixed { return 'literal'; }
}

function showCleanItems(CleanItems $items, string $name): void
{
    echo twig()->render('{{ items.extra|raw }}', ['items' => $items]);
    echo twig()->render('{{ items["extra"]|raw }}', ['items' => $items]);
    echo twig()->render('{{ items[name]|raw }}', ['items' => $items, 'name' => $name]);
}

// An object that is no ArrayAccess has no keys: its property and its getter are only attributes
final class Page
{
    public string $title = '';
    public function getExtra(): string { return $this->title; }
}

$page = new Page();
$page->title = untrusted();
echo twig()->render('{{ items["title"]|raw }}', ['items' => $page]);
echo twig()->render('{{ items["extra"]|raw }}', ['items' => $page]);
echo twig()->render('{{ items[name]|raw }}', ['items' => $page, 'name' => 'title']);
