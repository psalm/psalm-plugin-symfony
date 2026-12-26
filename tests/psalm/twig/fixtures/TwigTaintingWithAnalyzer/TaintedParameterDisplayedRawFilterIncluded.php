<?php // A tainted parameter is displayed with only the raw filter by an included template

namespace TwigTaintingWithAnalyzer\TaintedParameterDisplayedRawFilterIncluded;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterDisplayedRawFilterIncluded/index.html.twig', ['untrusted' => $_GET['untrusted']]);
