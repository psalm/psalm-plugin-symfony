<?php // One tainted parameter of the twig (oddly located) template is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigOddlyLocatedTemplate;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTwigOddlyLocatedTemplate/index.html.twig', ['untrusted' => $untrusted]);
