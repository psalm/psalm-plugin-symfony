<?php // A tainted parameter given to a function is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenFunctionDisplayedRaw;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenFunctionDisplayedRaw/index.html.twig', ['untrusted' => $_GET['untrusted']]);
