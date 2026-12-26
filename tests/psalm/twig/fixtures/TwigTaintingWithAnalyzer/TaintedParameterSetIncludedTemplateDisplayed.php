<?php // A tainted parameter set by an included template is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterSetIncludedTemplateDisplayed;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterSetIncludedTemplateDisplayed/index.html.twig', ['untrusted' => $_GET['untrusted']]);
