<?php // One tainted parameter of the twig template is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigTemplateDisplayedRaw;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTwigTemplateDisplayedRaw/index.html.twig', ['untrusted' => $untrusted]);
