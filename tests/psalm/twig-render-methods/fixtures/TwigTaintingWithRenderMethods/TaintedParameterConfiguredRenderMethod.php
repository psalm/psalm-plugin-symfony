<?php // A tainted parameter of a configured render method is displayed with the raw filter

namespace TwigTaintingWithRenderMethods\TaintedParameterConfiguredRenderMethod;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo (new \Renderer())->render('TwigTaintingWithRenderMethods/TaintedParameterConfiguredRenderMethod/index.html.twig', ['untrusted' => $untrusted]);
