<?php // What an object specialized by instance holds is displayed with only the raw filter through a method of its parent class returning what an override returns of it

namespace TwigTaintingWithAnalyzer\WhatObjectSpecializedInstanceHoldsDisplayed;

/**
 * @psalm-api
 * @psalm-immutable
 */
class Base
{
    public function __construct(public string $value)
    {
    }

    public function me(): self
    {
        return $this->pick();
    }

    protected function pick(): self
    {
        return new self('literal');
    }
}

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Child extends Base
{
    #[\Override]
    protected function pick(): self
    {
        return $this;
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatObjectSpecializedInstanceHoldsDisplayed/index.html.twig', ['item' => new Child(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
