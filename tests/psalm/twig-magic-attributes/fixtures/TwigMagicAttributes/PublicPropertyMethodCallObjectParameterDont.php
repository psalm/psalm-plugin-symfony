<?php // A public property and a method call of an object parameter don't give what its __get returns

namespace TwigMagicAttributes\PublicPropertyMethodCallObjectParameterDont;

/** @psalm-api */
final class Bag
{
    public string $title = 'literal';

    private string $value = '';

    public function set(string $value): void
    {
        $this->value = $value;
    }

    public function getName(): string
    {
        return 'literal';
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
echo twig()->render('TwigMagicAttributes/PublicPropertyMethodCallObjectParameterDont/BagTitle/index.html.twig', ['bag' => $bag]);
echo twig()->render('TwigMagicAttributes/PublicPropertyMethodCallObjectParameterDont/BagName/index.html.twig', ['bag' => $bag]);
