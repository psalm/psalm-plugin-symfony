<?php // An argument that reaches a sink in the body of a PHP callable is reported there, even if the template does not print the call

namespace Callables\SinkInBodyIsReported;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('print', [self::class, 'printFilter']),
            new TwigFilter('print_in_if', [self::class, 'printFilterInIf']),
            new TwigFilter('write', [self::class, 'write']),
            new TwigFilter('write_escaped', [self::class, 'writeEscaped'], ['is_safe' => ['html']]),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('print', [self::class, 'printFunction']),
            new TwigFunction('print_in_do', [self::class, 'printFunctionInDo']),
            new TwigFunction('print_in_closure', static function (string $value): string {
                echo $value; // error: TaintedHtml, TaintedTextWithQuotes

                return '';
            }),
            new TwigFunction('write_escaped', [self::class, 'writeEscaped'], ['is_safe' => ['html']]),
        ];
    }

    public function getTests(): array
    {
        return [
            new TwigTest('printed', [self::class, 'printTest']),
            new TwigTest('printed_in_if', [self::class, 'printTestInIf']),
        ];
    }

    // One method for each case: Psalm follows a taint through a method that prints once, so a case would hide the others

    public static function printFilter(string $value): string
    {
        return (string) print $value; // error: TaintedHtml, TaintedTextWithQuotes
    }

    public static function printFilterInIf(string $value): string
    {
        return (string) print $value; // error: TaintedHtml, TaintedTextWithQuotes
    }

    public static function printFunction(string $value): string
    {
        return (string) print $value; // error: TaintedHtml, TaintedTextWithQuotes
    }

    public static function printFunctionInDo(string $value): string
    {
        return (string) print $value; // error: TaintedHtml, TaintedTextWithQuotes
    }

    public static function printTest(string $value): bool
    {
        return (bool) print $value; // error: TaintedHtml, TaintedTextWithQuotes
    }

    public static function printTestInIf(string $value): bool
    {
        return (bool) print $value; // error: TaintedHtml, TaintedTextWithQuotes
    }

    public static function write(string $value, string $file): string
    {
        file_put_contents($file, $value); // error: TaintedFile

        return '';
    }

    public static function writeEscaped(string $value, string $file): string
    {
        file_put_contents($file, 'escaped');

        return htmlspecialchars($value, ENT_QUOTES);
    }
}

final class Helper
{
    public function printInMethod(string $value): string
    {
        return (string) print $value; // error: TaintedHtml, TaintedTextWithQuotes
    }
}

$untrusted = ['untrusted' => untrusted(), 'helper' => new Helper()];

echo twig()->render('{{ untrusted|print }}', $untrusted);
echo twig()->render('{{ print(untrusted) }}', $untrusted);
echo twig()->render('{{ print_in_closure(untrusted) }}', $untrusted);
echo twig()->render('{{ helper.printInMethod(untrusted) }}', $untrusted);
echo twig()->render("{{ untrusted is printed ? 'yes' : 'no' }}", $untrusted);

// The template does not print the call
echo twig()->render("{% if (untrusted|print_in_if) == '' %}Shown{% endif %}", $untrusted);
echo twig()->render('{% if untrusted is printed_in_if %}Shown{% endif %}', $untrusted);
echo twig()->render('{% do print_in_do(untrusted) %}', $untrusted);

// Only the name of the file reaches the sink. The value comes out escaped by the body: is_safe stops Twig from doing it
echo twig()->render("{{ 'value'|write(untrusted) }}", $untrusted);
echo twig()->render("{{ untrusted|write_escaped('app.log') }}", $untrusted);
echo twig()->render("{{ write_escaped(untrusted, 'app.log') }}", $untrusted);
