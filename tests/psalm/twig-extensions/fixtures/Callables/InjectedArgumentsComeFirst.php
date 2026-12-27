<?php // What Twig gives a PHP callable by its options comes before the arguments of the template, which go to the parameters after it

namespace Callables\InjectedArgumentsComeFirst;

use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('after_charset', [self::class, 'afterCharset'], ['needs_charset' => true]),
            new TwigFilter('after_environment', [self::class, 'afterEnvironment'], ['needs_environment' => true]),
            new TwigFilter('after_context', [self::class, 'afterContext'], ['needs_context' => true]),
            new TwigFilter('after_all', [self::class, 'afterAll'], ['needs_charset' => true, 'needs_environment' => true, 'needs_context' => true]),
            new TwigFilter('after_*_of_name', [self::class, 'afterPartOfName']),
        ];
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('after_environment', [self::class, 'afterEnvironment'], ['needs_environment' => true])];
    }

    // Each returns its last parameter only

    public static function afterCharset(string $charset, string $value, string $suffix): string
    {
        return $suffix;
    }

    public static function afterEnvironment(Environment $environment, string $value, string $suffix): string
    {
        return $suffix;
    }

    /** @param array<string, mixed> $context */
    public static function afterContext(array $context, string $value, string $suffix): string
    {
        return $suffix;
    }

    /** @param array<string, mixed> $context */
    public static function afterAll(string $charset, Environment $environment, array $context, string $value, string $suffix): string
    {
        return $suffix;
    }

    public static function afterPartOfName(string $part, string $value, string $suffix): string
    {
        return $suffix;
    }
}

$untrusted = ['untrusted' => untrusted()];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'value'|after_charset(untrusted)|raw }}", $untrusted);
echo twig()->render("{{ untrusted|after_charset('suffix')|raw }}", $untrusted);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'value'|after_environment(untrusted)|raw }}", $untrusted);
echo twig()->render("{{ untrusted|after_environment('suffix')|raw }}", $untrusted);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'value'|after_context(untrusted)|raw }}", $untrusted);
echo twig()->render("{{ untrusted|after_context('suffix')|raw }}", $untrusted);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'value'|after_all(untrusted)|raw }}", $untrusted);
echo twig()->render("{{ untrusted|after_all('suffix')|raw }}", $untrusted);

// The part of the name that the pattern leaves open
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'value'|after_part_of_name(untrusted)|raw }}", $untrusted);
echo twig()->render("{{ untrusted|after_part_of_name('suffix')|raw }}", $untrusted);

// In a function, also with names
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ after_environment('value', untrusted)|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ after_environment(suffix = untrusted, value = 'value')|raw }}", $untrusted);
echo twig()->render("{{ after_environment(untrusted, 'suffix')|raw }}", $untrusted);
echo twig()->render("{{ after_environment(value = untrusted, suffix = 'suffix')|raw }}", $untrusted);
