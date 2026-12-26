<?php // A parameter of a twig template rendered elsewhere with a tainted parameter of the same name is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\ParameterTwigTemplateRenderedElsewhereTainted;

echo twig()->render('TwigTaintingWithAnalyzer/ParameterTwigTemplateRenderedElsewhereTainted/other.html.twig', ['untrusted' => $_GET['untrusted']]);
echo twig()->render('TwigTaintingWithAnalyzer/ParameterTwigTemplateRenderedElsewhereTainted/index.html.twig', ['untrusted' => strtoupper('literal')]);
