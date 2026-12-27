<?php // A template is named by its path in the directory of the twigRootPath option, here layouts/

namespace TemplateIsNamedByConfiguredRoot;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('page.html.twig', ['untrusted' => untrusted()]);
