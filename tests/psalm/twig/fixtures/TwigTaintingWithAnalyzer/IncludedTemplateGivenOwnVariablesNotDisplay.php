<?php // An included template only given its own variables does not display a tainted parameter

namespace TwigTaintingWithAnalyzer\IncludedTemplateGivenOwnVariablesNotDisplay;

echo twig()->render('TwigTaintingWithAnalyzer/IncludedTemplateGivenOwnVariablesNotDisplay/index.html.twig', ['untrusted' => $_GET['untrusted']]);
