<?php // A tainted parameter of a configured render method is displayed with autoescaping

namespace TwigTaintingWithRenderMethods\TaintedParameterConfiguredRenderMethodDisplayed;

$untrusted = $_GET['untrusted'];
echo (new \Renderer())->render('TwigTaintingWithRenderMethods/TaintedParameterConfiguredRenderMethodDisplayed/index.html.twig', ['untrusted' => $untrusted]);
