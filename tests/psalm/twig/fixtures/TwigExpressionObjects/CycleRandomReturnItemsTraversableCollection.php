<?php // cycle and random return items of a Traversable collection rather than the collection itself

namespace TwigExpressionObjects\CycleRandomReturnItemsTraversableCollection;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-api */
final class SafeItem { public string $name = ''; }
/**
 * @psalm-api
 * @implements \IteratorAggregate<int, SafeItem>
 */
final class TaintedCollection implements \IteratorAggregate
{
    public string $name = '';
    /** @return \Traversable<int, SafeItem> */
    #[\Override]
    public function getIterator(): \Traversable { return new \ArrayIterator([new SafeItem()]); }
}

$collection = new TaintedCollection();
$collection->name = untrusted();
echo twig()->render('TwigExpressionObjects/CycleRandomReturnItemsTraversableCollection/CycleCollection0NameRaw/index.html.twig', ['collection' => $collection]);
echo twig()->render('TwigExpressionObjects/CycleRandomReturnItemsTraversableCollection/RandomCollectionNameRaw/index.html.twig', ['collection' => $collection]);
