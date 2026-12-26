<?php // A tainted parameter given by name to the macro parameter displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenNameMacroParameter;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenNameMacroParameter/index.html.twig', ['untrusted' => $_GET['untrusted']]);
