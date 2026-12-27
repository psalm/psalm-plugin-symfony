<?php // A template takes what an ArrayObject or a generator holds only from the methods that return it

namespace Methods\MethodReturnsWhatBuiltinObjectHolds;

$bag = new \ArrayObject(['name' => untrusted()]);

// Several builtin classes have `getArrayCopy()` and `offsetGet()`, only ArrayObject has `exchangeArray()`
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for value in bag.getArrayCopy() %}{{ value|raw }}{% endfor %}', ['bag' => $bag]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ bag.offsetGet("name")|raw }}', ['bag' => $bag]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for value in bag.exchangeArray([]) %}{{ value|raw }}{% endfor %}', ['bag' => $bag]);
echo twig()->render('{{ bag.count()|raw }}', ['bag' => $bag]);
echo twig()->render('{{ bag.getFlags()|raw }}', ['bag' => $bag]);

/** @return \Generator<int, string, mixed, string> */
function generate(): \Generator
{
    yield untrusted();

    return untrusted();
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ generator.current()|raw }}', ['generator' => generate()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ generator.getReturn()|raw }}', ['generator' => generate()]);
