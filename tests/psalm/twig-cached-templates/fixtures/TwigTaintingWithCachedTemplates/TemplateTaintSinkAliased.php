<?php // The template has a taint sink and is aliased

namespace TwigTaintingWithCachedTemplates\TemplateTaintSinkAliased;

$untrusted = $_GET['untrusted'];
twig()->render('@Acme188/index.html.twig', ['untrusted' => $untrusted]); // error: TaintedHtml, TaintedTextWithQuotes
