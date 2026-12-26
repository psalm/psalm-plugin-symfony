<?php // Each argument of a template goes to the parameter of the PHP callable that Twig gives it to

namespace Callables\ArgumentsReachTheirParameters;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('third', [self::class, 'getThird']),
            new TwigFilter('first_of_variadic', [self::class, 'getFirst'], ['is_variadic' => true]),
            new TwigFilter('join_variadic', [self::class, 'joinVariadic'], ['is_variadic' => true]),
            new TwigFilter('join_array', [self::class, 'joinArray'], ['is_variadic' => true]),
        ];
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('third', [self::class, 'getThird'])];
    }

    public static function getThird(string $first, string $second = '', string $third = ''): string
    {
        return $third;
    }

    public static function getFirst(string $first, string ...$others): string
    {
        return $first;
    }

    public static function joinVariadic(string $first, string ...$others): string
    {
        return $first.implode('', $others);
    }

    /** @param array<string> $others */
    public static function joinArray(string $first, array $others = []): string
    {
        return $first.implode('', $others);
    }
}

final class Helper
{
    public function thirdOfMethod(string $first, string $second = '', string $third = ''): string
    {
        return $third;
    }
}

$untrusted = ['untrusted' => untrusted(), 'helper' => new Helper()];

// By position: the filtered value is the first one
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'first'|third('second', untrusted)|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ third('first', 'second', untrusted)|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ helper.thirdOfMethod('first', 'second', untrusted)|raw }}", $untrusted);
echo twig()->render("{{ untrusted|third('second', 'third')|raw }}", $untrusted);
echo twig()->render("{{ 'first'|third(untrusted, 'third')|raw }}", $untrusted);
echo twig()->render("{{ third(untrusted, 'second', 'third')|raw }}", $untrusted);
echo twig()->render("{{ helper.thirdOfMethod('first', untrusted, 'third')|raw }}", $untrusted);

// By name
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'first'|third(third = untrusted)|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ third('first', third = untrusted)|raw }}", $untrusted);
echo twig()->render("{{ 'first'|third(second = untrusted)|raw }}", $untrusted);
echo twig()->render("{{ third('first', second = untrusted)|raw }}", $untrusted);

// A variadic parameter, or the array that Twig gives a variadic filter, takes the arguments that are left
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'first'|join_variadic('second', untrusted)|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'first'|join_array('second', untrusted)|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'first'|join_array(other = untrusted)|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ untrusted|first_of_variadic('second')|raw }}", $untrusted);
echo twig()->render("{{ 'first'|first_of_variadic('second', untrusted)|raw }}", $untrusted);
