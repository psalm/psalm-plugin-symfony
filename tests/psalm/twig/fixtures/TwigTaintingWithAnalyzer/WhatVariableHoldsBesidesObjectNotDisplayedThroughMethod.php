<?php // What a variable holds besides an object is not displayed through a method that unrelated classes specialized by instance have, not returning what their objects hold

namespace TwigTaintingWithAnalyzer\WhatVariableHoldsBesidesObjectNotDisplayedThroughMethod;

/**
 * @psalm-api
 * @psalm-capabilities read-props|write-this-props|write-refs
 */
final class Comment
{
    private int $views = 0;

    /** @psalm-capabilities read-props|write-this-props|write-refs */
    public function view(): void
    {
        ++$this->views;
    }

    /** @psalm-pure */
    public function getIdStr174(): string
    {
        return 'literal';
    }
}

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Photo
{
    /** @psalm-pure */
    public function getIdStr174(): string
    {
        return 'literal';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/WhatVariableHoldsBesidesObjectNotDisplayedThroughMethod/index.html.twig', ['item' => $_GET['untrusted']]);
echo twig()->render('TwigTaintingWithAnalyzer/WhatVariableHoldsBesidesObjectNotDisplayedThroughMethod/index.html.twig', ['item' => new Comment()]);
