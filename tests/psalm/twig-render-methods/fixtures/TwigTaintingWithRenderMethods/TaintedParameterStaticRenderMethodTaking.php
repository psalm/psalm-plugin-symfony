<?php // A tainted parameter of a static render method taking the template and the variables as later arguments is displayed with the raw filter

namespace TwigTaintingWithRenderMethods\TaintedParameterStaticRenderMethodTaking;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo \StaticRenderer::fetch(__DIR__, 'TwigTaintingWithRenderMethods/TaintedParameterStaticRenderMethodTaking/index.html.twig', ['untrusted' => $untrusted]);
