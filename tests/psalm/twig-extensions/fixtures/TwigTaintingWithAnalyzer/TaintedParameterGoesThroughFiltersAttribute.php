<?php // A tainted parameter goes through the filters of an attribute extension, and is displayed with the raw filter

// psalm-tester: requires twig/twig >=3.21

namespace TwigTaintingWithAnalyzer\TaintedParameterGoesThroughFiltersAttribute;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGoesThroughFiltersAttribute/index.html.twig', ['untrusted' => $_GET['untrusted']]);
