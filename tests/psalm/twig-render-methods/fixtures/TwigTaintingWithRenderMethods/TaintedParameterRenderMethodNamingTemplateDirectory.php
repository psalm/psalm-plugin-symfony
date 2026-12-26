<?php // A tainted parameter of a render method naming the template in a directory out of the template root is displayed with the raw filter

namespace TwigTaintingWithRenderMethods\TaintedParameterRenderMethodNamingTemplateDirectory;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo \DirectoryRenderer::fetch(__DIR__ . '/../../views', 'TwigTaintingWithRenderMethods/TaintedParameterRenderMethodNamingTemplateDirectory/page.html.twig', ['untrusted' => $untrusted]);
