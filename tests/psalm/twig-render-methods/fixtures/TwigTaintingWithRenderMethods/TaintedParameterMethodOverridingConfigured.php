<?php // A tainted parameter of a method overriding a configured render method is displayed with the raw filter

namespace TwigTaintingWithRenderMethods\TaintedParameterMethodOverridingConfigured;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo (new \OverridingRenderer())->render('TwigTaintingWithRenderMethods/TaintedParameterMethodOverridingConfigured/index.html.twig', ['untrusted' => $untrusted]);
