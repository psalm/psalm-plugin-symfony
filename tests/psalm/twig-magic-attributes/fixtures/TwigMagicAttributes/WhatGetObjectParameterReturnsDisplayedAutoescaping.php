<?php // What the __get of an object parameter returns is displayed with autoescaping on

namespace TwigMagicAttributes\WhatGetObjectParameterReturnsDisplayedAutoescaping;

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
echo twig()->render('TwigMagicAttributes/WhatGetObjectParameterReturnsDisplayedAutoescaping/index.html.twig', ['bag' => $bag]);
