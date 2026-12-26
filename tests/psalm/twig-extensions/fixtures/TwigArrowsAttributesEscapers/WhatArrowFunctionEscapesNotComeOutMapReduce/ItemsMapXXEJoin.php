<?php // What an arrow function escapes does not come out of map and reduce | items|map(x => x|e)|join

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionEscapesNotComeOutMapReduce\ItemsMapXXEJoin;

echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionEscapesNotComeOutMapReduce/ItemsMapXXEJoin/index.html.twig', ['items' => [$_GET['untrusted']]]);
