<?php // The tainted attribute of the first item of a parameter is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedAttributeFirstItemParameterDisplayed;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedAttributeFirstItemParameterDisplayed/index.html.twig', ['users' => [['name' => $_GET['untrusted'], 'id' => 'literal']]]);
