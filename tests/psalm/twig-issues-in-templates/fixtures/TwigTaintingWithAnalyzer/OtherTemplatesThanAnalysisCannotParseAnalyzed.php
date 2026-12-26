<?php // The other templates than one the analysis cannot parse are analyzed

namespace TwigTaintingWithAnalyzer\OtherTemplatesThanAnalysisCannotParseAnalyzed;

echo twig()->render('TwigTaintingWithAnalyzer/OtherTemplatesThanAnalysisCannotParseAnalyzed/index.html.twig', ['untrusted' => $_GET['untrusted']]);
