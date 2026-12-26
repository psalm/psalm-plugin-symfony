<?php // What a filter or a function gives is tainted by all it is given, unless it is a number

namespace Printing\FilterResultIsTainted;

final class Price
{
    public function amountIn(string $currency): string
    {
        return '1 '.$currency;
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|upper|raw }}', ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|first|raw }}', ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'Hello %s'|format(untrusted)|raw }}", ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ max(untrusted, 'literal')|raw }}", ['untrusted' => untrusted()]);

// A number cannot hold markup
echo twig()->render('{{ untrusted|length|raw }}', ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ price.amountIn(untrusted)|raw }}', ['price' => new Price(), 'untrusted' => untrusted()]);
echo twig()->render('{{ price.amountIn(untrusted)|length|raw }}', ['price' => new Price(), 'untrusted' => untrusted()]);
