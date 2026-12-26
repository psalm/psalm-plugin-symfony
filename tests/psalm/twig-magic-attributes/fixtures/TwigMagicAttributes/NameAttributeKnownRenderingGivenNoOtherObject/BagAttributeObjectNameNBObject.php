<?php // The name of an attribute only known when rendering is given to no other object and to no other attribute | Bag | {{ attribute(object, name) }}{% for n in ['a', 'b'] %}{{ object.other|raw }}{% endfor %}

namespace TwigMagicAttributes\NameAttributeKnownRenderingGivenNoOtherObject\BagAttributeObjectNameNBObject;

/** @psalm-api */
final class Bag
{
    public function __get(string $name): string
    {
        return 'No ' . $name;
    }

    public function __isset(string $name): bool
    {
        return true;
    }
}

/** @psalm-api */
final class Calls
{
    /** @param array<array-key, mixed> $arguments */
    public function __call(string $name, array $arguments): string
    {
        return 'No ' . $name;
    }
}

/**
 * @psalm-api
 * @implements \ArrayAccess<string, string>
 */
final class Items implements \ArrayAccess
{
    #[\Override]
    public function offsetExists(mixed $offset): bool
    {
        return true;
    }

    #[\Override]
    public function offsetGet(mixed $offset): mixed
    {
        return 'No ' . $offset;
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
final class Holder
{
    public Bag $bag;

    public function __construct()
    {
        $this->bag = new Bag();
    }
}

/** @psalm-api */
final class Page
{
    public string $title = 'literal';
}

echo twig()->render('TwigMagicAttributes/NameAttributeKnownRenderingGivenNoOtherObject/BagAttributeObjectNameNBObject/index.html.twig', ['object' => new Bag(), 'name' => untrusted()]);
