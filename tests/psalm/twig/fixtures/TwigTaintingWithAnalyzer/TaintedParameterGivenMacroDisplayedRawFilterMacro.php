<?php // A tainted parameter given to a macro is displayed with only the raw filter by the macro through a variable set to what it gives

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMacroDisplayedRawFilterMacro;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMacroDisplayedRawFilterMacro/index.html.twig', ['name' => $_GET['untrusted']]);
