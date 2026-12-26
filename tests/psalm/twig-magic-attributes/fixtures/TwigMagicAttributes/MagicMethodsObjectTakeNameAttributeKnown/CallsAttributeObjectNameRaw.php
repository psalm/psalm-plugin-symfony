<?php // The magic methods of an object take the name of an attribute only known when rendering | Calls | {{ attribute(object, name)|raw }}

namespace TwigMagicAttributes\MagicMethodsObjectTakeNameAttributeKnown\CallsAttributeObjectNameRaw;

/** @psalm-api */
final class Calls
{
    /** @param array<array-key, mixed> $arguments */
    public function __call(string $name, array $arguments): string
    {
        return 'No ' . $name;
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/MagicMethodsObjectTakeNameAttributeKnown/CallsAttributeObjectNameRaw/index.html.twig', ['object' => new Calls(), 'name' => untrusted()]);
