<?php // A tainted parameter given to the macro parameter displayed escaped, another one being displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMacroParameterDisplayed;

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMacroParameterDisplayed/index.html.twig', ['untrusted' => $_GET['untrusted']]);
