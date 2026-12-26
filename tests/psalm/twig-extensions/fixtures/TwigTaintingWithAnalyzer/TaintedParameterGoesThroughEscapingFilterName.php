<?php // A tainted parameter goes through an escaping filter whose name matches a pattern, and is displayed with the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGoesThroughEscapingFilterName;

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGoesThroughEscapingFilterName/index.html.twig', ['untrusted' => $_GET['untrusted']]);
