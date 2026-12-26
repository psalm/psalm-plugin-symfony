<?php // The template has a taint sink and is rendered using the old alias notation

namespace TwigTaintingWithCachedTemplates\TemplateTaintSinkRenderedUsingOldAlias;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml
// error: TaintedTextWithQuotes
twig()->render('Acme190Bundle::index.html.twig', ['untrusted' => $untrusted]);
