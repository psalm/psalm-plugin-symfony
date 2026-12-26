<?php // What an arrow function returns of the items comes out of map and reduce | items|find(x => x == 'a')

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionReturnsItemsComesOutMap\ItemsFindXX;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionReturnsItemsComesOutMap/ItemsFindXX/index.html.twig', ['items' => [$_GET['untrusted']], 'users' => [new User(\is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]]);
