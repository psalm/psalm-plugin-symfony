<?php // One parameter of the twig rendering is tainted but autoescaping is on

namespace TwigTaintingWithCachedTemplates\ParameterTwigRenderingTaintedButAutoescaping;

$untrusted = $_GET['untrusted'];
twig()->render('TwigTaintingWithCachedTemplates/ParameterTwigRenderingTaintedButAutoescaping/index.html.twig', ['untrusted' => $untrusted]);
