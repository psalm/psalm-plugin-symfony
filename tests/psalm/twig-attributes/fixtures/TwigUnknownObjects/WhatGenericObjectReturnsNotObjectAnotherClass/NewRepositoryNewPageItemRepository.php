<?php // What a generic object returns is not an object of another class than its type argument | new Repository(new Page()) | {% for item in repository.names %}{{ item.name|raw }}{% endfor %}

namespace TwigUnknownObjects\WhatGenericObjectReturnsNotObjectAnotherClass\NewRepositoryNewPageItemRepository;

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

/** @psalm-api */
final class Page
{
    public string $name = 'literal';
}

/**
 * @psalm-api
 * @template T of object
 */
class Repository
{
    /** @param T $object */
    public function __construct(private object $object)
    {
    }

    /** @return T */
    public function one(): object
    {
        return $this->object;
    }

    /** @return list<T> */
    public function all(): array
    {
        return [$this->object];
    }

    /** @return Repository<T> */
    public function again(): self
    {
        return $this;
    }

    /** @return ($name is null ? Page : T) */
    public function find(?string $name = null): object
    {
        return null === $name ? new Page() : $this->object;
    }

    /** @return iterable<string> */
    public function names(): iterable
    {
        return ['literal'];
    }
}

/**
 * @psalm-api
 * @extends Repository<Page>
 */
final class ChildRepository extends Repository
{
}

/** @psalm-api */
final class Repositories
{
    /** @var Repository<Page> */
    public Repository $generic;
    public ChildRepository $child;

    public function __construct()
    {
        $this->generic = new Repository(new Page());
        $this->child = new ChildRepository(new Page());
    }
}

echo twig()->render('TwigUnknownObjects/WhatGenericObjectReturnsNotObjectAnotherClass/NewRepositoryNewPageItemRepository/index.html.twig', ['repository' => new Repository(new Page()), 'repositories' => new Repositories()]);
