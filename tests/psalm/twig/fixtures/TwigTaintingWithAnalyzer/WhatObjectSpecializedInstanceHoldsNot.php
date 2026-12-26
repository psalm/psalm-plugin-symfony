<?php // What an object specialized by instance holds is not displayed through a method of its class not returning it

namespace TwigTaintingWithAnalyzer\WhatObjectSpecializedInstanceHoldsNot;

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Box
{
    public function __construct(public string $value)
    {
    }

    /** @psalm-pure */
    public function getIdStr175(): string
    {
        return 'literal';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/WhatObjectSpecializedInstanceHoldsNot/index.html.twig', ['item' => new Box(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
