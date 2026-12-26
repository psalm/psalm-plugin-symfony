<?php // A tainted parameter given to an included template with `with` and a variable is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenIncludedTemplateVariable;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenIncludedTemplateVariable/index.html.twig', ['untrusted' => $_GET['untrusted']]);
