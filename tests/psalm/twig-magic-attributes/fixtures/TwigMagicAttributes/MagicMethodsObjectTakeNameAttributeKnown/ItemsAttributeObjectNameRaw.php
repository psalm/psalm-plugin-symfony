<?php // The magic methods of an object take the name of an attribute only known when rendering | Items | {{ attribute(object, name)|raw }}

namespace TwigMagicAttributes\MagicMethodsObjectTakeNameAttributeKnown\ItemsAttributeObjectNameRaw;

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

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/MagicMethodsObjectTakeNameAttributeKnown/ItemsAttributeObjectNameRaw/index.html.twig', ['object' => new Items(), 'name' => untrusted()]);
