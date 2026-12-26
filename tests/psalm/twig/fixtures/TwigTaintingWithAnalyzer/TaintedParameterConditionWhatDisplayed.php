<?php // A tainted parameter is only the condition of what is displayed

namespace TwigTaintingWithAnalyzer\TaintedParameterConditionWhatDisplayed;

$untrusted = $_GET['untrusted'];
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterConditionWhatDisplayed/index.html.twig', ['untrusted' => $untrusted]);
