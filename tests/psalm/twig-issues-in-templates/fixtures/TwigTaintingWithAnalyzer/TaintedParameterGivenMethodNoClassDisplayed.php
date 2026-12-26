<?php // A tainted parameter given to a method no class has is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMethodNoClassDisplayed;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMethodNoClassDisplayed/index.html.twig', ['price' => new \stdClass(), 'untrusted' => $_GET['untrusted']]);
