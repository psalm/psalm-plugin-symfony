<?php // A tainted parameter goes through a filter whose PHP callable returns a number

namespace TwigTaintingWithAnalyzer\TaintedParameterGoesThroughFilterPHPCallable;

$untrusted = $_GET['untrusted'];
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGoesThroughFilterPHPCallable/index.html.twig', ['untrusted' => $untrusted]);
