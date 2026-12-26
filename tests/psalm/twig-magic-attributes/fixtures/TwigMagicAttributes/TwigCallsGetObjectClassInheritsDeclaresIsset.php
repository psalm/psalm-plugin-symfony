<?php // Twig calls the __get of an object whose class inherits it and declares __isset

namespace TwigMagicAttributes\TwigCallsGetObjectClassInheritsDeclaresIsset;

/** @psalm-api */
class Bag
{
    private string $value = '';

    public function set(string $value): void
    {
        $this->value = $value;
    }

    public function __get(string $name): string
    {
        return $this->value;
    }
}

/** @psalm-api */
final class ChildBag extends Bag
{
    public function __isset(string $name): bool
    {
        return true;
    }
}

$bag = new ChildBag();
$bag->set(untrusted());

function show(Bag $bag): void
{
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('TwigMagicAttributes/TwigCallsGetObjectClassInheritsDeclaresIsset/index.html.twig', ['bag' => $bag]);
}

show($bag);
