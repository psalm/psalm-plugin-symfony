<?php // One tainted parameter of the twig rendering is displayed with some filter followed by the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigRenderingDisplayedSome;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTwigRenderingDisplayedSome/index.html.twig', ['untrusted' => $untrusted]);
