<?php // The template has a taint sink and is aliased using the old notation

namespace TwigTaintingWithCachedTemplates\TemplateTaintSinkAliasedUsingOldNotation;

$untrusted = $_GET['untrusted'];
twig()->render('@Acme189/index.html.twig', ['untrusted' => $untrusted]); // error: TaintedHtml, TaintedTextWithQuotes
