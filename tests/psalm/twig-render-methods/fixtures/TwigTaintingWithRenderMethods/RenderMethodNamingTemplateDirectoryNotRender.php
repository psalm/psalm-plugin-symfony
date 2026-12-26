<?php // A render method naming the template in a directory does not render the template of the same name in the template root

namespace TwigTaintingWithRenderMethods\RenderMethodNamingTemplateDirectoryNotRender;

$untrusted = $_GET['untrusted'];
echo \DirectoryRenderer::fetch(__DIR__ . '/../../templates/emails', 'TwigTaintingWithRenderMethods/RenderMethodNamingTemplateDirectoryNotRender/index.html.twig', ['untrusted' => $untrusted]);
