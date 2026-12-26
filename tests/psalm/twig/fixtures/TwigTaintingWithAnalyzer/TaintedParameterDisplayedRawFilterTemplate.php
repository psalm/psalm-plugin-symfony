<?php // A tainted parameter is displayed with only the raw filter by a template included by an included template

namespace TwigTaintingWithAnalyzer\TaintedParameterDisplayedRawFilterTemplate;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterDisplayedRawFilterTemplate/index.html.twig', ['untrusted' => $_GET['untrusted']]);
