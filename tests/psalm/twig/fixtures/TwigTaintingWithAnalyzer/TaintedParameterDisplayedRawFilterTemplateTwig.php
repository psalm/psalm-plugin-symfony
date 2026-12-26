<?php // A tainted parameter is displayed with only the raw filter by the template a twig template extends

namespace TwigTaintingWithAnalyzer\TaintedParameterDisplayedRawFilterTemplateTwig;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterDisplayedRawFilterTemplateTwig/index.html.twig', ['untrusted' => $_GET['untrusted']]);
