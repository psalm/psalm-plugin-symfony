<?php // What an object held by an object specialized by instance holds is displayed with only the raw filter through a method of its parent class returning what an override returns of it

namespace TwigTaintingWithAnalyzer\WhatObjectHeldObjectSpecializedInstanceHolds;

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Inner
{
    public function __construct(private string $value)
    {
    }

    public function getValue(): string
    {
        return $this->value;
    }
}

/**
 * @psalm-api
 * @psalm-immutable
 */
class Base
{
    public function __construct(protected Inner $inner)
    {
    }

    public function getInner(): Inner
    {
        return $this->pick();
    }

    protected function pick(): Inner
    {
        return new Inner('literal');
    }
}

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Child extends Base
{
    #[\Override]
    protected function pick(): Inner
    {
        return $this->inner;
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatObjectHeldObjectSpecializedInstanceHolds/index.html.twig', ['item' => new Child(new Inner(is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''))]);
