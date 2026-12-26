<?php // The magic methods of an object take the name of an attribute only known when rendering | Bag | {% include 'part.html.twig' with {part: object} %}

namespace TwigMagicAttributes\MagicMethodsObjectTakeNameAttributeKnown\BagIncludePartHtmlTwigPart;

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
echo twig()->render('TwigMagicAttributes/MagicMethodsObjectTakeNameAttributeKnown/BagIncludePartHtmlTwigPart/index.html.twig', ['object' => new Bag(), 'name' => untrusted()]);
