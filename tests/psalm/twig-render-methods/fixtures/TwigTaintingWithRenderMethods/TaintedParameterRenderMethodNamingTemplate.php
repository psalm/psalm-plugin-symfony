<?php // A tainted parameter of a render method naming the template in a directory of the template root is displayed with the raw filter

namespace TwigTaintingWithRenderMethods\TaintedParameterRenderMethodNamingTemplate;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo \DirectoryRenderer::fetch(__DIR__ . '/../../templates/TwigTaintingWithRenderMethods/TaintedParameterRenderMethodNamingTemplate/emails', 'welcome.html.twig', ['untrusted' => $untrusted]);
