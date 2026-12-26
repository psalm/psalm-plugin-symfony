<?php // Another attribute of a parameter with a tainted attribute is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\AnotherAttributeParameterTaintedAttribute;

echo twig()->render('TwigTaintingWithAnalyzer/AnotherAttributeParameterTaintedAttribute/index.html.twig', ['user' => ['name' => $_GET['untrusted'], 'id' => 'literal']]);
