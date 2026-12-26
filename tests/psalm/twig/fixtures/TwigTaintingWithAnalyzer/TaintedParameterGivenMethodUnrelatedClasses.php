<?php // A tainted parameter given to a method that unrelated classes have is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMethodUnrelatedClasses;

/**
 * @psalm-api
 * @psalm-pure
 */
final class Price
{
    public function formatPrice178(string $currency): string
    {
        return '' === $currency ? '1' : '2';
    }
}

/**
 * @psalm-api
 * @psalm-pure
 */
final class Discount
{
    public function formatPrice178(string $currency): string
    {
        return '' === $currency ? '1' : '2';
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMethodUnrelatedClasses/index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
