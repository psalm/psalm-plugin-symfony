<?php // What a filter gives comes from the result of its arrow function, or from the items that the function chose

namespace ArrowFunctions\ResultComesOutOfFilter;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('apply_of_project', [self::class, 'apply'])];
    }

    /**
     * @param list<string>             $values
     * @param \Closure(string): string $arrow
     *
     * @return list<string>
     */
    public static function apply(array $values, \Closure $arrow): array
    {
        return array_map($arrow, $values);
    }
}

final class User
{
    public function __construct(public string $name)
    {
    }
}

$items = ['items' => [untrusted()]];
$users = ['users' => [new User(untrusted())]];

// map gives the results
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|map(x => x)|first|raw }}', $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ items|map(x => 'a' ~ x)|join|raw }}", $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ users|map(u => u.name)|first|raw }}', $users);
echo twig()->render("{{ items|map(x => 'a')|first|raw }}", $items);
echo twig()->render('{{ items|map(x => x|e)|first|raw }}', $items);
echo twig()->render('{{ items|map(x => x|e)|join|raw }}', $items);

// reduce gives the last result
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ items|reduce((carry, x) => carry ~ x, '')|raw }}", $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|reduce((carry, x) => x)|raw }}', $items);
echo twig()->render("{{ items|reduce((carry, x) => carry ~ x|e, '')|raw }}", $items);

// filter, find and sort give the items
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ items|filter(x => x == 'a')|first|raw }}", $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ items|find(x => x == 'a')|raw }}", $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|sort((a, b) => a == b)|first|raw }}', $items);

// A filter of the project can give the results
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|apply_of_project(x => x)|first|raw }}', $items);
