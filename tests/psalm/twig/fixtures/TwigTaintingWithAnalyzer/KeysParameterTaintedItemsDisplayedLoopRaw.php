<?php // The keys of a parameter with tainted items are displayed in a loop with only the raw filter

namespace TwigTaintingWithAnalyzer\KeysParameterTaintedItemsDisplayedLoopRaw;

echo twig()->render('TwigTaintingWithAnalyzer/KeysParameterTaintedItemsDisplayedLoopRaw/index.html.twig', ['items' => ['literal' => $_GET['untrusted']]]);
