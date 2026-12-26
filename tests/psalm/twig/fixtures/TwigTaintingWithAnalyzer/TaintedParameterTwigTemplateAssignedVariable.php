<?php // One tainted parameter of the twig template is assigned to a variable and this variable is displayed

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigTemplateAssignedVariable;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTwigTemplateAssignedVariable/index.html.twig', ['untrusted' => $untrusted]);
