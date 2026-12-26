<?php // A tainted parameter given to a macro is displayed escaped by the macro

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenMacroDisplayedEscaped;

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenMacroDisplayedEscaped/index.html.twig', ['untrusted' => $_GET['untrusted']]);
