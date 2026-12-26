<?php // A tainted parameter of the twig template is displayed with only the raw filter, then escaped

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigTemplateDisplayedRawFilter;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTwigTemplateDisplayedRawFilter/index.html.twig', ['untrusted' => $_GET['untrusted']]);
