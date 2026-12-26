<?php // A tainted parameter is displayed with only the raw filter by a block overridden by an embed

namespace TwigTaintingWithAnalyzer\TaintedParameterDisplayedRawFilterBlock;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterDisplayedRawFilterBlock/index.html.twig', ['untrusted' => $_GET['untrusted']]);
