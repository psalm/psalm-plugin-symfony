<?php // A tainted parameter given to a method and its override, neither returning it, is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMethodOverrideNeither;

/**
 * @psalm-api
 * @psalm-pure
 */
abstract class BasePrice
{
    public function formatPrice179(string $currency): string
    {
        return '' === $currency ? '1' : '2';
    }
}

/**
 * @psalm-api
 * @psalm-pure
 */
final class Price extends BasePrice
{
    #[\Override]
    public function formatPrice179(string $currency): string
    {
        return '' === $currency ? '1' : '2';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMethodOverrideNeither/index.html.twig', ['price' => new Price(), 'untrusted' => $_GET['untrusted']]);
