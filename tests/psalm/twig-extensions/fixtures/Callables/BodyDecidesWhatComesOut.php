<?php // A filter, a function or a method gives what the body of its PHP callable returns, without what the body or @psalm-taint-escape escapes

namespace Callables\BodyDecidesWhatComesOut;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('trim_in_body', [self::class, 'trim']),
            new TwigFilter('escape_in_body', [self::class, 'escape']),
            new TwigFilter('trim_declared_safe', [self::class, 'trim'], ['is_safe' => ['html']]),
            new TwigFilter('*_escape', [self::class, 'returnAsEscaped']),
            new TwigFilter('trim_in_closure', static fn (string $value): string => trim($value)),
            new TwigFilter('escape_in_closure', static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES)),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('trim_in_body', [self::class, 'trim']),
            new TwigFunction('escape_in_body', [self::class, 'escape']),
            new TwigFunction('escape_in_closure', static function (string $value): string {
                return htmlspecialchars($value, ENT_QUOTES);
            }),
        ];
    }

    public static function trim(string $value): string
    {
        $trimmed = trim($value);

        return $trimmed;
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }

    /**
     * @psalm-taint-escape html
     * @psalm-taint-escape has_quotes
     */
    public static function returnAsEscaped(string $strategy, string $value): string
    {
        return $value;
    }
}

// Psalm finds the methods that a template calls by their names, in all classes: these are in this fixture only
final class Helper
{
    public function trimInMethod(string $value): string
    {
        return trim($value);
    }

    public function escapeInMethod(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}

final class Proxy
{
    /** @param list<mixed> $arguments */
    public function __call(string $name, array $arguments): string
    {
        return $name.' '.(string) $arguments[0];
    }
}

$untrusted = ['untrusted' => untrusted(), 'helper' => new Helper(), 'proxy' => new Proxy()];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|trim_in_body|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ trim_in_body(untrusted)|raw }}', $untrusted);
echo twig()->render('{{ untrusted|escape_in_body|raw }}', $untrusted);
echo twig()->render('{{ escape_in_body(untrusted)|raw }}', $untrusted);

// The body returns the value, but the method says that it escapes it
echo twig()->render('{{ untrusted|html_escape|raw }}', $untrusted);

// Twig trusts the option is_safe and escapes nothing, but the body does not escape either
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|trim_declared_safe }}', $untrusted);

// The callable is a closure
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|trim_in_closure|raw }}', $untrusted);
echo twig()->render('{{ untrusted|escape_in_closure|raw }}', $untrusted);
echo twig()->render('{{ escape_in_closure(untrusted)|raw }}', $untrusted);

// The template calls a method, or one that no class has: __call answers it
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ helper.trimInMethod(untrusted)|raw }}', $untrusted);
echo twig()->render('{{ helper.escapeInMethod(untrusted)|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ proxy.methodOfNoClass(untrusted)|raw }}', $untrusted);
