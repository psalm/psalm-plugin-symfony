<?php // A tainted parameter given to a macro beyond its parameters is displayed with only the raw filter by the macro

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMacroBeyondParameters;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMacroBeyondParameters/index.html.twig', ['untrusted' => $_GET['untrusted']]);
