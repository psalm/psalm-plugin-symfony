<?php // One parameter of the twig rendering is tainted but autoescaping is on

namespace TwigTaintingWithAnalyzer\ParameterTwigRenderingTaintedButAutoescaping;

$untrusted = $_GET['untrusted'];
echo twig()->render('TwigTaintingWithAnalyzer/ParameterTwigRenderingTaintedButAutoescaping/index.html.twig', ['untrusted' => $untrusted]);
