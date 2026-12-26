<?php // A tainted parameter given to a getter returning it, called by the name of its attribute, is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenGetterReturningCalled;

/**
 * @psalm-api
 * @psalm-pure
 */
final class Price
{
    /** @psalm-pure */
    public function getFormattedPrice(string $currency): string
    {
        return '1 '.$currency;
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenGetterReturningCalled/index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
