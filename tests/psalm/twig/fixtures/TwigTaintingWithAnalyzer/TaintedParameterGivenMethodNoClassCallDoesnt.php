<?php // A tainted parameter given to a method that no class has and __call doesn't return is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMethodNoClassCallDoesnt;

/**
 * @psalm-api
 * @psalm-pure
 */
final class PriceProxy
{
    /** @param list<mixed> $arguments */
    public function __call(string $name, array $arguments): string
    {
        return [] === $arguments ? $name : '1';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMethodNoClassCallDoesnt/index.html.twig', ['price' => new PriceProxy(), 'untrusted' => $_GET['untrusted']]);
