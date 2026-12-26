<?php // The magic methods of an object take the name of an attribute only known when rendering | Bag | {{ attribute(object, name)|raw }}

namespace TwigMagicAttributes\MagicMethodsObjectTakeNameAttributeKnown\BagAttributeObjectNameRaw;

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

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/MagicMethodsObjectTakeNameAttributeKnown/BagAttributeObjectNameRaw/index.html.twig', ['object' => new Bag(), 'name' => untrusted()]);
