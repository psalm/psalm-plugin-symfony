<?php // A tainted parameter given to an included template with `with` is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenIncludedTemplate;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenIncludedTemplate/index.html.twig', ['untrusted' => $_GET['untrusted']]);
