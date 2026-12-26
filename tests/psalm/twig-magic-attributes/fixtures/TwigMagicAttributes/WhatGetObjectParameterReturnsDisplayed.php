<?php // What the __get of an object parameter returns is displayed

namespace TwigMagicAttributes\WhatGetObjectParameterReturnsDisplayed;

/** @psalm-api */
final class Bag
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

    public function __isset(string $name): bool
    {
        return true;
    }
}

$bag = new Bag();
$bag->set(untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/WhatGetObjectParameterReturnsDisplayed/BagExtraRaw/index.html.twig', ['bag' => $bag]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/WhatGetObjectParameterReturnsDisplayed/AttributeBagExtraRaw/index.html.twig', ['bag' => $bag]);
