<?php // Twig does not call the __get of an object without __isset

namespace TwigMagicAttributes\TwigNotCallGetObjectWithoutIsset;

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

$bag = new Bag();
$bag->set(untrusted());

function show(Bag $bag): void
{
    echo twig()->render('TwigMagicAttributes/TwigNotCallGetObjectWithoutIsset/BagExtra/index.html.twig', ['bag' => $bag]);
    echo twig()->render('TwigMagicAttributes/TwigNotCallGetObjectWithoutIsset/AttributeBagExtra/index.html.twig', ['bag' => $bag]);
}

show($bag);
