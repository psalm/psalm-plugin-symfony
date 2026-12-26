<?php // A tainted parameter given to a method that no class has but __call returns is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMethodNoClassButCall;

/**
 * @psalm-api
 * @psalm-pure
 */
final class PriceProxy
{
    /** @param list<mixed> $arguments */
    public function __call(string $name, array $arguments): string
    {
        return $name.' '.(string) $arguments[0];
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMethodNoClassButCall/index.html.twig', ['price' => new PriceProxy(), 'untrusted' => $_GET['untrusted']]);
