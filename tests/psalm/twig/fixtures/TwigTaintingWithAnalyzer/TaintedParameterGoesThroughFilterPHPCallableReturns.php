<?php // A tainted parameter goes through a filter whose PHP callable returns what it is given, and is displayed with the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGoesThroughFilterPHPCallableReturns;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGoesThroughFilterPHPCallableReturns/index.html.twig', ['untrusted' => $untrusted]);
