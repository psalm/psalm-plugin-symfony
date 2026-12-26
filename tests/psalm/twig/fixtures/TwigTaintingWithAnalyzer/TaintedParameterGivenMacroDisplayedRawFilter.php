<?php // A tainted parameter given to a macro is displayed with only the raw filter by the macro

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMacroDisplayedRawFilter;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMacroDisplayedRawFilter/index.html.twig', ['untrusted' => $_GET['untrusted']]);
