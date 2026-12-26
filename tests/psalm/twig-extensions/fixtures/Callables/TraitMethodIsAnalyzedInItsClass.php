<?php // The body of a method that a class has from a trait is followed as that of the class

namespace Callables\TraitMethodIsAnalyzedInItsClass;

trait HelperTrait
{
    public function trimInTrait(string $value): string
    {
        return trim($value);
    }

    public function escapeInTrait(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }

    public function printInTrait(string $value): string
    {
        return Printer::print($value);
    }
}

// Not in the trait: psalm-tester checks an error in a trait only when it runs the whole suite
final class Printer
{
    public static function print(string $value): string
    {
        return (string) print $value; // error: TaintedHtml, TaintedTextWithQuotes
    }
}

final class Helper
{
    use HelperTrait;
}

$untrusted = ['untrusted' => untrusted(), 'helper' => new Helper()];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ helper.trimInTrait(untrusted)|raw }}', $untrusted);
echo twig()->render('{{ helper.escapeInTrait(untrusted)|raw }}', $untrusted);
echo twig()->render('{{ helper.printInTrait(untrusted) }}', $untrusted);
