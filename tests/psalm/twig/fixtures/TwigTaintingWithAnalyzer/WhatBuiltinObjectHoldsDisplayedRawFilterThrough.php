<?php // What a builtin object holds is displayed with only the raw filter through the only method of its name giving it back

namespace TwigTaintingWithAnalyzer\WhatBuiltinObjectHoldsDisplayedRawFilterThrough;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatBuiltinObjectHoldsDisplayedRawFilterThrough/index.html.twig', ['bag' => new \ArrayObject([$_GET['untrusted']])]);
