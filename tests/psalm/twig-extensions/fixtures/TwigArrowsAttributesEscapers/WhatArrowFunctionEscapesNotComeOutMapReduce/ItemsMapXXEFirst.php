<?php // What an arrow function escapes does not come out of map and reduce | items|map(x => x|e)|first

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionEscapesNotComeOutMapReduce\ItemsMapXXEFirst;

echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionEscapesNotComeOutMapReduce/ItemsMapXXEFirst/index.html.twig', ['items' => [$_GET['untrusted']]]);
