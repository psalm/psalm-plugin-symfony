<?php // A tainted attribute of a parameter of the twig template is displayed with autoescaping on

namespace TwigTaintingWithAnalyzer\TaintedAttributeParameterTwigTemplateDisplayed;

echo twig()->render('TwigTaintingWithAnalyzer/TaintedAttributeParameterTwigTemplateDisplayed/index.html.twig', ['user' => ['name' => $_GET['untrusted']]]);
