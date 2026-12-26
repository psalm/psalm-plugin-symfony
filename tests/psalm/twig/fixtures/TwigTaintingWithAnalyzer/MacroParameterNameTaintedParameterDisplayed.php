<?php // A macro parameter with the name of a tainted parameter is displayed with only the raw filter, given something else

namespace TwigTaintingWithAnalyzer\MacroParameterNameTaintedParameterDisplayed;

echo twig()->render('TwigTaintingWithAnalyzer/MacroParameterNameTaintedParameterDisplayed/index.html.twig', ['untrusted' => $_GET['untrusted']]);
