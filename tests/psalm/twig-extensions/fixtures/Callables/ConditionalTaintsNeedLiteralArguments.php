<?php // A condition of @psalm-taint-escape or @psalm-taint-sink is resolved with the literal arguments of the call

namespace Callables\ConditionalTaintsNeedLiteralArguments;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('encode_for', [self::class, 'encodeFor']),
            new TwigFilter('*_encoded', [self::class, 'encodeForName']),
            new TwigFilter('run_in', [self::class, 'runIn']),
        ];
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('encode_for', [self::class, 'encodeFor'])];
    }

    /** @psalm-taint-escape ($strategy is 'html' ? 'html'|'has_quotes' : null) */
    public static function encodeFor(string $value, string $strategy = 'html'): string
    {
        return 'html' === $strategy ? htmlspecialchars($value, ENT_QUOTES) : $value;
    }

    /** @psalm-taint-escape ($strategy is 'html' ? 'html'|'has_quotes' : null) */
    public static function encodeForName(string $strategy, string $value): string
    {
        return 'html' === $strategy ? htmlspecialchars($value, ENT_QUOTES) : $value;
    }

    /** @psalm-taint-sink ($language is 'shell' ? 'shell' : 'sql') $code */
    public static function runIn(string $code, string $language): string
    {
        return '' === $code ? '' : $language;
    }
}

final class Helper
{
    /** @psalm-taint-escape ($strategy is 'html' ? 'html'|'has_quotes' : null) */
    public function encodeInMethod(string $value, string $strategy = 'html'): string
    {
        return 'html' === $strategy ? htmlspecialchars($value, ENT_QUOTES) : $value;
    }
}

$untrusted = ['untrusted' => untrusted(), 'strategy' => untrusted(), 'helper' => new Helper()];

// The argument, or the default value, meets the condition
echo twig()->render("{{ untrusted|encode_for('html')|raw }}", $untrusted);
echo twig()->render('{{ untrusted|encode_for|raw }}', $untrusted);
echo twig()->render("{{ encode_for(untrusted, 'html')|raw }}", $untrusted);
echo twig()->render('{{ encode_for(untrusted)|raw }}', $untrusted);
echo twig()->render("{{ helper.encodeInMethod(untrusted, 'html')|raw }}", $untrusted);
echo twig()->render('{{ helper.encodeInMethod(untrusted)|raw }}', $untrusted);

// The argument does not meet it, or is not a literal
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ untrusted|encode_for('url')|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|encode_for(strategy)|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ encode_for(untrusted, 'url')|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ encode_for(untrusted, strategy)|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ helper.encodeInMethod(untrusted, 'url')|raw }}", $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ helper.encodeInMethod(untrusted, strategy)|raw }}', $untrusted);

// The part of the name of a filter that its pattern leaves open is a literal argument too
echo twig()->render('{{ untrusted|html_encoded|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|url_encoded|raw }}', $untrusted);

// A sink depends on the argument in the same way. It is reported for the variable and for its conversion to a string
// error: TaintedShell, TaintedShell
echo twig()->render("{{ untrusted|run_in('shell') }}", $untrusted);
// error: TaintedSql, TaintedSql
echo twig()->render("{{ untrusted|run_in('sql') }}", $untrusted);
