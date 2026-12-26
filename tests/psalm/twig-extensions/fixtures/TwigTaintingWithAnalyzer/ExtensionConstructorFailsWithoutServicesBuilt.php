<?php // An extension whose constructor fails without its services is built without it

namespace TwigTaintingWithAnalyzer\ExtensionConstructorFailsWithoutServicesBuilt;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/ExtensionConstructorFailsWithoutServicesBuilt/index.html.twig', ['untrusted' => $_GET['untrusted']]);
