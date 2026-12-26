<?php // One tainted parameter of the twig template is rendered with only the raw filter but the not displayed

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigTemplateRenderedRawFilter;

$untrusted = $_GET['untrusted'];
twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTwigTemplateRenderedRawFilter/index.html.twig', ['untrusted' => $untrusted]);
