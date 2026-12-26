<?php // What a builtin object holds is displayed with only the raw filter through a method of its class giving it back

namespace TwigTaintingWithAnalyzer\WhatBuiltinObjectHoldsDisplayedRawFilter;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatBuiltinObjectHoldsDisplayedRawFilter/index.html.twig', ['bag' => new \ArrayObject([$_GET['untrusted']])]);
