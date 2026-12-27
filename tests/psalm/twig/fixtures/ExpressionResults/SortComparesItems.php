<?php // The arrow function of `sort` is given items of the array in both parameters

namespace ExpressionResults\SortComparesItems;

final class User
{
    public string $name = '';
}

final class Names
{
    /** @psalm-taint-sink html $name */
    public function compareFirst(string $name): int // error: TaintedHtml
    {
        return \strlen($name);
    }

    /** @psalm-taint-sink html $name */
    public function compareSecond(string $name): int // error: TaintedHtml
    {
        return \strlen($name);
    }
}

$user = new User();
$user->name = untrusted();

echo twig()->render('{% set sorted = users|sort((a, b) => names.compareFirst(a.name)) %}', ['users' => [$user], 'names' => new Names()]);
echo twig()->render('{% set sorted = users|sort((a, b) => names.compareSecond(b.name)) %}', ['users' => [$user], 'names' => new Names()]);
