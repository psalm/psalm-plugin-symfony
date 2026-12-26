<?php // The magic methods of an object take the name of an attribute only known when rendering | Holder | {% include 'part.html.twig' with {part: object.bag} %}

namespace TwigMagicAttributes\MagicMethodsObjectTakeNameAttributeKnown\HolderIncludePartHtmlTwigPart;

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
echo twig()->render('TwigMagicAttributes/MagicMethodsObjectTakeNameAttributeKnown/HolderIncludePartHtmlTwigPart/index.html.twig', ['object' => new Holder(), 'name' => untrusted()]);
