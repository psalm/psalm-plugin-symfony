<?php // The name of a template is its path in the template directory, or else its path in the project

namespace Rendering\TemplateFileIsFoundByItsName;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('Rendering/in-directory.html.twig', ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('views/Rendering/outside-directory.html.twig', ['untrusted' => untrusted()]);

// Variables hold the name and the parameters
$template = 'Rendering/named-by-variable.html.twig';
$parameters = ['untrusted' => untrusted()];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render($template, $parameters);
