<?php // An extension whose constructor needs no arguments is built with it

namespace TwigTaintingWithAnalyzer\ExtensionConstructorNeedsNoArgumentsBuilt;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/ExtensionConstructorNeedsNoArgumentsBuilt/index.html.twig', ['untrusted' => $_GET['untrusted']]);
