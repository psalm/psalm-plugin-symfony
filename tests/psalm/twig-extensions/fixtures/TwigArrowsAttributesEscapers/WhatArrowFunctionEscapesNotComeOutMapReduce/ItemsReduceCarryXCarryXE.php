<?php // What an arrow function escapes does not come out of map and reduce | items|reduce((carry, x) => carry ~ x|e, '')

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionEscapesNotComeOutMapReduce\ItemsReduceCarryXCarryXE;

echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionEscapesNotComeOutMapReduce/ItemsReduceCarryXCarryXE/index.html.twig', ['items' => [$_GET['untrusted']]]);
