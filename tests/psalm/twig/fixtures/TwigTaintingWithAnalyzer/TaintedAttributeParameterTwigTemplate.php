<?php // A tainted attribute of a parameter of the twig template is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedAttributeParameterTwigTemplate;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedAttributeParameterTwigTemplate/index.html.twig', ['user' => ['name' => $_GET['untrusted']]]);
