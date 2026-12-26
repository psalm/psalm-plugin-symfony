<?php // What an arrow function escapes does not come out of map and reduce | items|map(x => 'a')|first

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionEscapesNotComeOutMapReduce\ItemsMapXFirst;

echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionEscapesNotComeOutMapReduce/ItemsMapXFirst/index.html.twig', ['items' => [$_GET['untrusted']]]);
