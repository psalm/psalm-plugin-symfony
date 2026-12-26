<?php // One parameter of the twig rendering is tainted with inheritance

namespace TwigTaintingWithAnalyzer\ParameterTwigRenderingTaintedInheritance;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/ParameterTwigRenderingTaintedInheritance/index.html.twig', ['untrusted' => $untrusted]);
