<?php // A tainted parameter is displayed with the raw filter when an extension cannot be instantiated without its constructor

namespace TwigTaintingWithAnalyzer\TaintedParameterDisplayedRawFilterExtension;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterDisplayedRawFilterExtension/index.html.twig', ['untrusted' => $_GET['untrusted']]);
