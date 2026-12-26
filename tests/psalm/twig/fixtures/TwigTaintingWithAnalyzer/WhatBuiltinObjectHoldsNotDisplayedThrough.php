<?php // What a builtin object holds is not displayed through a method of its class not giving it back

namespace TwigTaintingWithAnalyzer\WhatBuiltinObjectHoldsNotDisplayedThrough;

echo twig()->render('TwigTaintingWithAnalyzer/WhatBuiltinObjectHoldsNotDisplayedThrough/Count/index.html.twig', ['bag' => new \ArrayObject([$_GET['untrusted']])]);
echo twig()->render('TwigTaintingWithAnalyzer/WhatBuiltinObjectHoldsNotDisplayedThrough/GetFlags/index.html.twig', ['bag' => new \ArrayObject([$_GET['untrusted']])]);
