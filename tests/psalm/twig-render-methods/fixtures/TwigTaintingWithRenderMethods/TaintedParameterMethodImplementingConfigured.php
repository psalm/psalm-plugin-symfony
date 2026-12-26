<?php // A tainted parameter of a method implementing a configured render method of an interface is displayed with the raw filter

namespace TwigTaintingWithRenderMethods\TaintedParameterMethodImplementingConfigured;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo (new \ImplementingRenderer())->show('TwigTaintingWithRenderMethods/TaintedParameterMethodImplementingConfigured/index.html.twig', ['untrusted' => $untrusted]);
