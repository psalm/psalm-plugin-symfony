<?php // A tainted property of an object an array holds is displayed with only the raw filter, whatever the type and the key | new Bag($user) | data.shape.item.name

namespace TwigArrayAttributes\TaintedPropertyObjectArrayHoldsDisplayedRaw\NewBagUserDataShapeItemName;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/**
 * @template T of object
 * @psalm-api
 * @implements \ArrayAccess<int, T>
 */
final class Bag implements \ArrayAccess
{
    /** @var T */
    public object $first;
    /** @param T $item */
    public function __construct(object $item) { $this->first = $item; }
    /** @return array{item: T} */
    public function shape(): array { return ['item' => $this->first]; }
    /** @return ($list is true ? array{a: T} : array{b: T}) */
    public function either(bool $list): array { return $list ? ['a' => $this->first] : ['b' => $this->first]; }
    #[\Override]
    public function offsetExists(mixed $offset): bool { return true; }
    /** @return T */
    #[\Override]
    public function offsetGet(mixed $offset): object { return $this->first; }
    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void {}
    #[\Override]
    public function offsetUnset(mixed $offset): void {}
}
/** @psalm-api */
class Node
{
    public string $name = '';
    /** @return array{self: static} */
    public function shape(): array { return ['self' => $this]; }
}
/** @psalm-api */
final class Leaf extends Node { public string $title = ''; }
$leaf = new Leaf();
$leaf->title = untrusted();
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectArrayHoldsDisplayedRaw/NewBagUserDataShapeItemName/index.html.twig', ['data' => new Bag($user)]);
