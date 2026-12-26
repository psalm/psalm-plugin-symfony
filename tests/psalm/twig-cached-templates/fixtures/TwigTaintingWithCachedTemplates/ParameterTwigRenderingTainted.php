<?php // One parameter of the twig rendering is tainted

namespace TwigTaintingWithCachedTemplates\ParameterTwigRenderingTainted;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml
// error: TaintedTextWithQuotes
twig()->render('TwigTaintingWithCachedTemplates/ParameterTwigRenderingTainted/index.html.twig', ['untrusted' => $untrusted]);
