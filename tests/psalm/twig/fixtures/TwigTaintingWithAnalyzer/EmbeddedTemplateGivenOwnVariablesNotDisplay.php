<?php // An embedded template only given its own variables does not display a tainted parameter

namespace TwigTaintingWithAnalyzer\EmbeddedTemplateGivenOwnVariablesNotDisplay;

echo twig()->render('TwigTaintingWithAnalyzer/EmbeddedTemplateGivenOwnVariablesNotDisplay/index.html.twig', ['untrusted' => $_GET['untrusted']]);
