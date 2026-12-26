<?php // A tainted parameter given to an embedded template is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenEmbeddedTemplate;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenEmbeddedTemplate/index.html.twig', ['untrusted' => $_GET['untrusted']]);
