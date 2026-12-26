<?php // Another attribute of the first item of a parameter with a tainted attribute is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\AnotherAttributeFirstItemParameterTainted;

echo twig()->render('TwigTaintingWithAnalyzer/AnotherAttributeFirstItemParameterTainted/index.html.twig', ['users' => [rand() => ['name' => $_GET['untrusted'], 'id' => 'literal']]]);
