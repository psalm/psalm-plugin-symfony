<?php // The items of a tainted parameter of the twig template are displayed in a loop with only the raw filter

namespace TwigTaintingWithAnalyzer\ItemsTaintedParameterTwigTemplateDisplayed;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/ItemsTaintedParameterTwigTemplateDisplayed/index.html.twig', ['items' => [$_GET['untrusted']]]);
