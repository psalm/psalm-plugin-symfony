<?php // What an arrow function returns of the items comes out of map and reduce | items|app_apply(x => x)|first

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionReturnsItemsComesOutMap\ItemsAppApplyXXFirst;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionReturnsItemsComesOutMap/ItemsAppApplyXXFirst/index.html.twig', ['items' => [$_GET['untrusted']], 'users' => [new User(\is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]]);
