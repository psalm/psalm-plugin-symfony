<?php // A tainted parameter given to a method not returning it is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMethodNotReturning;

/**
 * @psalm-api
 * @psalm-pure
 */
final class Price
{
    /** @psalm-pure */
    public function formatPrice167(string $currency, string $city = ''): string
    {
        return '' === $city ? '1 '.$currency : '1';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMethodNotReturning/index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
