<?php // The magic methods of an object take the name of an attribute only known when rendering | Holder | {{ attribute(object.bag, name)|raw }}

namespace TwigMagicAttributes\MagicMethodsObjectTakeNameAttributeKnown\HolderAttributeObjectBagName;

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
final class Holder
{
    public Bag $bag;

    public function __construct()
    {
        $this->bag = new Bag();
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/MagicMethodsObjectTakeNameAttributeKnown/HolderAttributeObjectBagName/index.html.twig', ['object' => new Holder(), 'name' => untrusted()]);
