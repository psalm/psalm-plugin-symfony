<?php // What an object specialized by instance holds is displayed with only the raw filter through the only method of its name

namespace TwigTaintingWithAnalyzer\WhatObjectSpecializedInstanceHoldsDisplayedRaw;

/**
 * @psalm-api
 * @psalm-taint-specialize
 * @psalm-immutable
 */
final class Box
{
    public function __construct(private string $value)
    {
    }

    public function getBoxedValue(): string
    {
        return $this->value;
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatObjectSpecializedInstanceHoldsDisplayedRaw/index.html.twig', ['item' => new Box(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
