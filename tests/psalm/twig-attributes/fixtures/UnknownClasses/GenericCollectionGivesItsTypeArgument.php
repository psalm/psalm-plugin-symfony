<?php // The items of a generic collection are of its type argument, in a loop and under a key

namespace UnknownClasses\GenericCollectionGivesItsTypeArgument;

final class User { public string $name = ''; }
final class Page { public string $name = ''; }

$user = new User();
$user->name = untrusted();

/**
 * @template T of object
 * @implements \ArrayAccess<int, T>
 */
abstract class Items implements \ArrayAccess
{
    /** @return T */
    abstract public function offsetGet(mixed $offset): object;
}

/** @template T */
final class Box
{
    /** @param T $item */
    public function __construct(public mixed $item) {}
}

/**
 * Its items are not of T, but of a type with T in it
 *
 * @template T
 * @implements \IteratorAggregate<int, Box<T>>
 */
final class Boxes implements \IteratorAggregate
{
    /** @param list<Box<T>> $boxes */
    public function __construct(private array $boxes) {}
    /** @return \Traversable<int, Box<T>> */
    public function getIterator(): \Traversable { return new \ArrayIterator($this->boxes); }
}

/**
 * @param Items<User> $users
 * @param Items<Page> $pages
 */
function key(Items $users, Items $pages): void
{
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ items[0].name|raw }}', ['items' => $users]);
    echo twig()->render('{{ items[0].name|raw }}', ['items' => $pages]);
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for box in boxes %}{{ box.item.name|raw }}{% endfor %}', ['boxes' => new Boxes([new Box(new User())])]);
echo twig()->render('{% for box in boxes %}{{ box.item.name|raw }}{% endfor %}', ['boxes' => new Boxes([new Box(new Page())])]);
