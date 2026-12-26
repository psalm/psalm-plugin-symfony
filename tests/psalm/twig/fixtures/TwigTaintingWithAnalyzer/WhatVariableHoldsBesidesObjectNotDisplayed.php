<?php // What a variable holds besides an object is not displayed through a method of the object returning something else

namespace TwigTaintingWithAnalyzer\WhatVariableHoldsBesidesObjectNotDisplayed;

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
    public function getIdStr172(): string
    {
        return 'literal';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/WhatVariableHoldsBesidesObjectNotDisplayed/index.html.twig', ['item' => $_GET['untrusted']]);
echo twig()->render('TwigTaintingWithAnalyzer/WhatVariableHoldsBesidesObjectNotDisplayed/index.html.twig', ['item' => new Comment()]);
