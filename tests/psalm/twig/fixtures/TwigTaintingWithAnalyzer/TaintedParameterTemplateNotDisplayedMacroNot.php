<?php // A tainted parameter of the template is not displayed by a macro, which does not see it

namespace TwigTaintingWithAnalyzer\TaintedParameterTemplateNotDisplayedMacroNot;

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterTemplateNotDisplayedMacroNot/index.html.twig', ['name' => $_GET['untrusted']]);
