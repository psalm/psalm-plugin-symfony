<?php // A variable set from an expression using a tainted parameter is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\VariableSetExpressionUsingTaintedParameter;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/VariableSetExpressionUsingTaintedParameter/index.html.twig', ['untrusted' => $_GET['untrusted']]);
