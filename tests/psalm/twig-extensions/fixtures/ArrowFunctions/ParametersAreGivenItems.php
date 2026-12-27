<?php // A sink in an arrow function of a template gets what the filter calls the function with

namespace ArrowFunctions\ParametersAreGivenItems;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('print_item', 'print_r'),
            new TwigFilter('map_of_project', [self::class, 'map']),
        ];
    }

    /**
     * @param list<string>             $values
     * @param \Closure(string): string $arrow
     *
     * @return list<string>
     */
    public static function map(array $values, \Closure $arrow): array
    {
        return array_map($arrow, $values);
    }
}

$items = ['items' => [untrusted()]];

// The filters of Twig give it the items
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|map(x => x|print_item)|join }}', $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|map((x, k) => k ~ x|print_item)|join }}', $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|filter(x => x|print_item)|join }}', $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|find(x => x|print_item) }}', $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|sort((a, b) => (a|print_item) == b)|join }}', $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ items|reduce((carry, x) => carry ~ x|print_item, '') }}", $items);

// The first parameter for reduce is the initial value
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|reduce((carry, x) => carry|print_item ~ x, untrusted) }}', ['items' => ['a'], 'untrusted' => untrusted()]);

// The operators do too
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items has some x => x|print_item }}', $items);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items has every x => x|print_item }}', $items);

// A filter of the project can call it with any of its other arguments
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ items|map_of_project(x => x|print_item)|join }}', $items);
