<?php // Without a templates directory, a template is named by its path in the project

namespace TemplateIsNamedByProjectPath;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('views/page.html.twig', ['untrusted' => untrusted()]);
