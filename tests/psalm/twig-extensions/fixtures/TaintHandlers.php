<?php // The plugins that add or remove taints are given the PHP call that a filter, a function or a method of a template makes

namespace TaintHandlers;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

// TaintHandler.php removes the taints of the calls named clean..., and adds one to those named dirty...

function cleanInFunction(string $value): string
{
    return $value;
}

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('static_method', [self::class, 'cleanInStaticMethod']),
            new TwigFilter('object_method', [$this, 'cleanInMethod']),
            new TwigFilter('php_function', 'TaintHandlers\cleanInFunction'),
            new TwigFilter('library_method', [\Library::class, 'cleanByName']),
            new TwigFilter('builtin', 'htmlspecialchars'),
            new TwigFilter('not_handled', [self::class, 'pass']),
            new TwigFilter('library_not_handled', [\Library::class, 'pass']),
            new TwigFilter('taint_added', [self::class, 'dirtyEscape']),
        ];
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('static_method', [self::class, 'cleanInStaticMethod'])];
    }

    public static function cleanInStaticMethod(string $value): string
    {
        return $value;
    }

    public function cleanInMethod(string $value): string
    {
        return $value;
    }

    public static function pass(string $value): string
    {
        return $value;
    }

    public static function dirtyEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}

final class Helper
{
    public function cleanInHelper(string $value): string
    {
        return $value;
    }

    public function notHandledInHelper(string $value): string
    {
        return $value;
    }
}

$untrusted = ['untrusted' => untrusted(), 'helper' => new Helper()];

// The handler removes the taints
echo twig()->render('{{ untrusted|static_method|raw }}', $untrusted);
echo twig()->render('{{ static_method(untrusted)|raw }}', $untrusted);
echo twig()->render('{{ untrusted|object_method|raw }}', $untrusted);
echo twig()->render('{{ untrusted|php_function|raw }}', $untrusted);
echo twig()->render('{{ untrusted|library_method|raw }}', $untrusted);
echo twig()->render('{{ helper.cleanInHelper(untrusted)|raw }}', $untrusted);
echo twig()->render('{{ untrusted|builtin|raw }}', $untrusted); // Psalm itself

// No handler does
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|not_handled|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|library_not_handled|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ helper.notHandledInHelper(untrusted)|raw }}', $untrusted);

// The handler adds the taint that the body removed
// error: TaintedHtml
echo twig()->render('{{ untrusted|taint_added|raw }}', $untrusted);

// A handler of Psalm reads the arguments: with the flags that escape tags and ampersands (3), JSON holds no HTML
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|json_encode|raw }}', $untrusted);
// error: TaintedTextWithQuotes
echo twig()->render('{{ untrusted|json_encode(3)|raw }}', $untrusted);
