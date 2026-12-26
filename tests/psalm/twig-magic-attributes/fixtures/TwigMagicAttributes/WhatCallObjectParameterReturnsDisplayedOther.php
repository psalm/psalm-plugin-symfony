<?php // What the __call of an object parameter returns is displayed, other classes having one

namespace TwigMagicAttributes\WhatCallObjectParameterReturnsDisplayedOther;

/** @psalm-api */
final class Caller
{
    private string $value = '';

    public function set(string $value): void
    {
        $this->value = $value;
    }

    public function __call(string $name, array $arguments): string
    {
        return $this->value;
    }
}

$caller = new Caller();
$caller->set(untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/WhatCallObjectParameterReturnsDisplayedOther/CallerAnythingAtAll/index.html.twig', ['caller' => $caller]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/WhatCallObjectParameterReturnsDisplayedOther/CallerAnythingAtAll2/index.html.twig', ['caller' => $caller]);
