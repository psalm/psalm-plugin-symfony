<?php // One tainted parameter of the twig template is displayed with autoescaping deactivated

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigTemplateDisplayed;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTwigTemplateDisplayed/index.html.twig', ['untrusted' => $untrusted]);
