<?php // What an arrow function returns of the items comes out of map and reduce | items|filter(x => x == 'a')|first

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionReturnsItemsComesOutMap\ItemsFilterXXFirst;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionReturnsItemsComesOutMap/ItemsFilterXXFirst/index.html.twig', ['items' => [$_GET['untrusted']], 'users' => [new User(\is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]]);
