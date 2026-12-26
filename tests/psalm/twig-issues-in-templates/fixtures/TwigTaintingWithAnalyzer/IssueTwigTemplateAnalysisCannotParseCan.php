<?php // The issue of a twig template the analysis cannot parse can be suppressed

namespace TwigTaintingWithAnalyzer\IssueTwigTemplateAnalysisCannotParseCan;

echo twig()->render('TwigTaintingWithAnalyzer/IssueTwigTemplateAnalysisCannotParseCan/index.html.twig', ['untrusted' => $_GET['untrusted']]);
