<?php // A tainted parameter given to a filter is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenFilterDisplayedRawFilter;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenFilterDisplayedRawFilter/index.html.twig', ['untrusted' => $_GET['untrusted']]);
