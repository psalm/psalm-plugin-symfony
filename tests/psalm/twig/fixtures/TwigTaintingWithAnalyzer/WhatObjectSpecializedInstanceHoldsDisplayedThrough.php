<?php // What an object specialized by instance holds is displayed through a method that unrelated classes have

namespace TwigTaintingWithAnalyzer\WhatObjectSpecializedInstanceHoldsDisplayedThrough;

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

    public function getIdStr177(): string
    {
        return $this->value;
    }
}

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Photo
{
    /** @psalm-pure */
    public function getIdStr177(): string
    {
        return 'literal';
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatObjectSpecializedInstanceHoldsDisplayedThrough/index.html.twig', ['item' => new Box(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
