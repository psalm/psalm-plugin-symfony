<?php // A tainted parameter with the name of a loop variable is displayed with only the raw filter after the loop

namespace TwigTaintingWithAnalyzer\TaintedParameterNameLoopVariableDisplayedRaw;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterNameLoopVariableDisplayedRaw/index.html.twig', ['item' => $_GET['untrusted'], 'items' => ['literal']]);
