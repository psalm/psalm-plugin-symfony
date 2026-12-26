<?php // A tainted property of an item of a Traversable wrapping its type parameter is displayed with only the raw filter

namespace TwigUnknownObjects\TaintedPropertyItemTraversableWrappingType;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-suppress MissingReturnType, InvalidReturnType, MixedReturnStatement */
function unknown(): mixed { return rand(0, 1) === 1 ? new User() : null; }
function anObject(): object { return new User(); }
/** @psalm-suppress MissingReturnType */
function undeclared() { return new User(); }

/** @psalm-api */
final class Holder
{
    /** @var mixed */
    public $unknown;
    public ?object $object = null;
    /** @var array<string, mixed> */
    public array $items = [];
    public string $title = '';

    /** @psalm-suppress MissingReturnType */
    public function getUndeclared()
    {
        return new User();
    }

    public function getSelf(): static
    {
        return $this;
    }
}

/** @psalm-api */
final class Bag
{
    private string $value = '';
    public function set(string $value): void { $this->value = $value; }
    public function __get(string $name): string { return $this->value; }
    public function __isset(string $name): bool { return true; }
    public function __call(string $name, array $arguments): string { return $this->value; }
}

/** @psalm-api */
interface Marker {}

/**
 * @psalm-api
 * @template T
 */
final class ItemBox
{
    /** @param T $item */
    public function __construct(public mixed $item) {}
}
/**
 * @psalm-api
 * @template T
 * @implements \IteratorAggregate<int, ItemBox<T>>
 */
final class BoxList implements \IteratorAggregate
{
    /** @param list<ItemBox<T>> $boxes */
    public function __construct(private array $boxes) {}
    /** @return \Traversable<int, ItemBox<T>> */
    #[\Override]
    public function getIterator(): \Traversable { return new \ArrayIterator($this->boxes); }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigUnknownObjects/TaintedPropertyItemTraversableWrappingType/index.html.twig', ['boxes' => new BoxList([new ItemBox($user)])]);
