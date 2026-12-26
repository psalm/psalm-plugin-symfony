<?php // What an arrow function returns of the items comes out of map and reduce | items|map(x => 'a' ~ x)|join

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionReturnsItemsComesOutMap\ItemsMapXXJoin;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionReturnsItemsComesOutMap/ItemsMapXXJoin/index.html.twig', ['items' => [$_GET['untrusted']], 'users' => [new User(\is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]]);
