<?php // A variable set from a tainted parameter, then set in a condition, is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\VariableSetTaintedParameterThenSetCondition;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/VariableSetTaintedParameterThenSetCondition/index.html.twig', ['untrusted' => $_GET['untrusted'], 'condition' => true]);
