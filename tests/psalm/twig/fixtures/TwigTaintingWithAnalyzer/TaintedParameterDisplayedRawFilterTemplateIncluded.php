<?php // A tainted parameter is displayed with only the raw filter by a template included with the include function

namespace TwigTaintingWithAnalyzer\TaintedParameterDisplayedRawFilterTemplateIncluded;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterDisplayedRawFilterTemplateIncluded/index.html.twig', ['untrusted' => $_GET['untrusted']]);
