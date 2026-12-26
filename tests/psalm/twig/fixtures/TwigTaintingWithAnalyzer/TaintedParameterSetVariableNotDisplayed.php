<?php // A tainted parameter set to a variable is not displayed with autoescaping on, next to a macro

namespace TwigTaintingWithAnalyzer\TaintedParameterSetVariableNotDisplayed;

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterSetVariableNotDisplayed/index.html.twig', ['name' => $_GET['untrusted']]);
