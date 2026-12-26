<?php // What a variable holds besides an object is not displayed through a method that unrelated classes have

namespace TwigTaintingWithAnalyzer\WhatVariableHoldsBesidesObjectNotDisplayedThrough;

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
    public function getIdStr173(): string
    {
        return 'literal';
    }
}

/**
 * @psalm-api
 * @psalm-capabilities read-props|write-this-props|write-refs
 */
final class Photo
{
    private int $likes = 0;

    /** @psalm-capabilities read-props|write-this-props|write-refs */
    public function like(): void
    {
        ++$this->likes;
    }

    /** @psalm-pure */
    public function getIdStr173(): string
    {
        return 'literal';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/WhatVariableHoldsBesidesObjectNotDisplayedThrough/index.html.twig', ['item' => $_GET['untrusted']]);
echo twig()->render('TwigTaintingWithAnalyzer/WhatVariableHoldsBesidesObjectNotDisplayedThrough/index.html.twig', ['item' => new Comment()]);
