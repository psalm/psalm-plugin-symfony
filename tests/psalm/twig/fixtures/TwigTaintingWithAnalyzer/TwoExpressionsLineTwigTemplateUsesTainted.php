<?php // Two expressions of a line of the twig template, only one of which uses a tainted parameter, are displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TwoExpressionsLineTwigTemplateUsesTainted;

echo twig()->render('TwigTaintingWithAnalyzer/TwoExpressionsLineTwigTemplateUsesTainted/index.html.twig', ['safe' => ['name' => 'literal'], 'untrusted' => ['name' => $_GET['untrusted']]]);
