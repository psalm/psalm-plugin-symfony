<?php // An attribute that an object has no public property for gives what its __get returns

namespace Get\GetGivesUnknownAttributes;

final class Bag
{
    public string $title = 'literal';
    private string $value = '';
    public function set(string $value): void { $this->value = $value; }
    public function getName(): string { return 'literal'; }
    public function __get(string $name): string { return $this->value; }
    public function __isset(string $name): bool { return true; }
}

$bag = new Bag();
$bag->set(untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ bag.extra|raw }}', ['bag' => $bag]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ attribute(bag, "extra")|raw }}', ['bag' => $bag]);
echo twig()->render('{{ bag.extra }}', ['bag' => $bag]);

// A public property, and a method: Twig does not call __get for these
echo twig()->render('{{ bag.title|raw }}', ['bag' => $bag]);
echo twig()->render('{{ bag.name()|raw }}', ['bag' => $bag]);

final class User { public string $name = ''; }
$user = new User();
$user->name = untrusted();

final class UserBag
{
    public function __get(string $name): User { return new User(); }
    public function __isset(string $name): bool { return true; }
}

// The object that __get returns has attributes too
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ bag.user.name|raw }}', ['bag' => new UserBag()]);
