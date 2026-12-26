<?php // One tainted parameter of the twig rendering is displayed with the raw filter followed by some other filter

namespace TwigTaintingWithAnalyzer\TaintedParameterTwigRenderingDisplayedRaw;

$untrusted = $_GET['untrusted'];
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTwigRenderingDisplayedRaw/index.html.twig', ['untrusted' => $untrusted]);
