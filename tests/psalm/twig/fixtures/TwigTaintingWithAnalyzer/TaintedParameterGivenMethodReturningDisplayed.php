<?php // A tainted parameter given to a method returning it is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMethodReturningDisplayed;

/**
 * @psalm-api
 * @psalm-pure
 */
final class Price
{
    /** @psalm-pure */
    public function formatPrice166(string $currency): string
    {
        return '1 '.$currency;
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMethodReturningDisplayed/index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
