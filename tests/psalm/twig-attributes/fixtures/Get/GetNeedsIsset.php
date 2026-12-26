<?php // Twig calls __get only for an object that has an __isset, which a class can get from a subclass

namespace Get\GetNeedsIsset;

class BagWithoutIsset
{
    public function __get(string $name): string { return untrusted(); }
}

class Bag
{
    public function __get(string $name): string { return untrusted(); }
}

final class ChildBag extends Bag
{
    public function __isset(string $name): bool { return true; }
}

function show(BagWithoutIsset $without, Bag $bag): void
{
    echo twig()->render('{{ bag.extra|raw }}', ['bag' => $without]);
    echo twig()->render('{{ attribute(bag, "extra")|raw }}', ['bag' => $without]);

    // May be a ChildBag
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ bag.extra|raw }}', ['bag' => $bag]);
}
