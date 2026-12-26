<?php // The first character of a tainted parameter is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\FirstCharacterTaintedParameterDisplayedRaw;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/FirstCharacterTaintedParameterDisplayedRaw/index.html.twig', ['name' => $_GET['untrusted']]);
