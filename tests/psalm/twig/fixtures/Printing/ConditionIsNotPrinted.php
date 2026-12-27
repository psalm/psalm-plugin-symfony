<?php // A condition prints one of its branches, not the value it checks

namespace Printing\ConditionIsNotPrinted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ (untrusted ? untrusted : 'none')|raw }}", ['untrusted' => untrusted()]);
echo twig()->render("{{ (untrusted ? 'set' : 'unset')|raw }}", ['untrusted' => untrusted()]);

// A comparison and a test give a boolean, a calculation gives a number
echo twig()->render("{{ (untrusted == 'a')|raw }}", ['untrusted' => untrusted()]);
echo twig()->render('{{ (untrusted is empty)|raw }}', ['untrusted' => untrusted()]);
echo twig()->render('{{ (untrusted|length + 1)|raw }}', ['untrusted' => untrusted()]);
