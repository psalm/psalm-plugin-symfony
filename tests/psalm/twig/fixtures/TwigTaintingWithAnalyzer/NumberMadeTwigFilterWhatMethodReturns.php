<?php // A number made by a Twig filter of what a method returns is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\NumberMadeTwigFilterWhatMethodReturns;

/**
 * @psalm-api
 * @psalm-pure
 */
final class Price
{
    public function formatPrice180(string $currency): string
    {
        return '1 '.$currency;
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/NumberMadeTwigFilterWhatMethodReturns/index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
