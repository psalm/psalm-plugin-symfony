<?php // Two tainted parameters of the twig template are displayed with only the raw filter, the second one

namespace TwigTaintingWithAnalyzer\TwoTaintedParametersTwigTemplateDisplayedRaw;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TwoTaintedParametersTwigTemplateDisplayedRaw/index.html.twig', ['first' => $_GET['first'], 'second' => $_GET['second']]);
