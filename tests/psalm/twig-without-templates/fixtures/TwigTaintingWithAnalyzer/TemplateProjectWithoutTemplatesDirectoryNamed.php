<?php // A template of a project without the templates directory is named after its path in the project

namespace TwigTaintingWithAnalyzer\TemplateProjectWithoutTemplatesDirectoryNamed;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('views/TwigTaintingWithAnalyzer/TemplateProjectWithoutTemplatesDirectoryNamed/index.html.twig', ['untrusted' => $untrusted]);
