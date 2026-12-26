<?php // A tainted parameter is a branch of what is displayed with the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterBranchWhatDisplayedRawFilter;

$untrusted = $_GET['untrusted'];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterBranchWhatDisplayedRawFilter/index.html.twig', ['untrusted' => $untrusted]);
