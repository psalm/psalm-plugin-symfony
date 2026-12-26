<?php // A twig template the analysis cannot parse is reported

namespace TwigTaintingWithAnalyzer\TwigTemplateAnalysisCannotParseReported;

echo twig()->render('TwigTaintingWithAnalyzer/TwigTemplateAnalysisCannotParseReported/UntrustedSomeUnknownFilter/index.html.twig', ['untrusted' => $_GET['untrusted']]);
echo twig()->render('TwigTaintingWithAnalyzer/TwigTemplateAnalysisCannotParseReported/SomeUnknownFunctionUnknownSome/index.html.twig', ['untrusted' => $_GET['untrusted']]);
echo twig()->render('TwigTaintingWithAnalyzer/TwigTemplateAnalysisCannotParseReported/SomeUnknownTagUnknownSome/index.html.twig', ['untrusted' => $_GET['untrusted']]);
