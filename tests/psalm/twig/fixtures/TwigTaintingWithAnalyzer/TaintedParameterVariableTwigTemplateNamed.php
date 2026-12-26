<?php // One tainted parameter (in a variable) of the twig template (named in a variable) is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterVariableTwigTemplateNamed;

$untrustedParameters = ['untrusted' => $_GET['untrusted']];
$template = 'TwigTaintingWithAnalyzer/TaintedParameterVariableTwigTemplateNamed/index.html.twig';

echo twig()->render($template, $untrustedParameters); // error: TaintedHtml, TaintedTextWithQuotes
