<?php // A tainted parameter of a render method naming the template in a directory given by a configured constant is displayed with the raw filter

namespace TwigTaintingWithRenderMethods\TaintedParameterRenderMethodNamingTemplateDirectoryGiven;

define('EMAILS_DIRECTORY', implode('/', ['', '..', '..', 'templates', 'TwigTaintingWithRenderMethods/TaintedParameterRenderMethodNamingTemplateDirectoryGiven', 'emails']));
$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo \DirectoryRenderer::fetch(__DIR__ . EMAILS_DIRECTORY, 'welcome.html.twig', ['untrusted' => $untrusted]);
