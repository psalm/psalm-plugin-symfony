<?php // The template of a bundle is found by both of its names, @Blog/index.html.twig and BlogBundle::index.html.twig, whichever it was compiled with

namespace BundleTemplateIsFoundByBothNotations;

$untrusted = ['untrusted' => untrusted()];

// compile.php says which name each template is compiled with
twig()->render('@Blog/index.html.twig', $untrusted); // error: TaintedHtml, TaintedTextWithQuotes
twig()->render('ForumBundle::index.html.twig', $untrusted); // error: TaintedHtml, TaintedTextWithQuotes
twig()->render('@Shop/index.html.twig', $untrusted); // error: TaintedHtml, TaintedTextWithQuotes
