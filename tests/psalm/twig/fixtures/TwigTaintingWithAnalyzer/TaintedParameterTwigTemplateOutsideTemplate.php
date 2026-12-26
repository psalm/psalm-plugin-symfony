<?php // One tainted parameter of a twig template outside of the template root directory is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigTemplateOutsideTemplate;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('views/TwigTaintingWithAnalyzer/TaintedParameterTwigTemplateOutsideTemplate/index.html.twig', ['untrusted' => $_GET['untrusted']]);
