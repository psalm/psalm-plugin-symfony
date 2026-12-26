<?php // What an object specialized by instance holds is not displayed through a method of its class reading it but not returning it

namespace TwigTaintingWithAnalyzer\WhatObjectSpecializedInstanceHoldsNotDisplayed;

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Box
{
    public function __construct(public string $value)
    {
    }

    public function getIdStr176(): string
    {
        return '' === $this->value ? 'empty' : 'literal';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/WhatObjectSpecializedInstanceHoldsNotDisplayed/index.html.twig', ['item' => new Box(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
