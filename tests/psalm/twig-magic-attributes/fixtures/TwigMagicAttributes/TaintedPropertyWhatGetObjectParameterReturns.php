<?php // A tainted property of what the __get of an object parameter returns is displayed with only the raw filter

namespace TwigMagicAttributes\TaintedPropertyWhatGetObjectParameterReturns;

/** @psalm-api */
final class User
{
    public string $name = '';
}

/** @psalm-api */
final class Bag
{
    public function __get(string $name): User
    {
        return new User();
    }

    public function __isset(string $name): bool
    {
        return true;
    }
}

$user = new User();
$user->name = untrusted();
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/TaintedPropertyWhatGetObjectParameterReturns/index.html.twig', ['bag' => new Bag()]);
