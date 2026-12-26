<?php // A tainted value given to a filter or a method whose PHP call no plugin escapes is displayed with the raw filter | helper.helper(untrusted)

namespace TwigTaintHandlers\TaintedValueGivenFilterMethodPHPCallNoPlugin\HelperHelperUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterMethodPHPCallNoPlugin/HelperHelperUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
