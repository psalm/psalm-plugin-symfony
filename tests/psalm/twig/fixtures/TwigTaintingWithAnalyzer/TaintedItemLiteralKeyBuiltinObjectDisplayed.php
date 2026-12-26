<?php // The tainted item of a literal key of a builtin object is displayed with only the raw filter through a method of its class giving it back

namespace TwigTaintingWithAnalyzer\TaintedItemLiteralKeyBuiltinObjectDisplayed;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedItemLiteralKeyBuiltinObjectDisplayed/index.html.twig', ['bag' => new \ArrayObject(['untrusted' => $_GET['untrusted'], 'literal' => 'literal'])]);
