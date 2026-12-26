<?php // What an arrow function returns of the items comes out of map and reduce | users|map(u => u.name)|first

namespace TwigArrowsAttributesEscapers\WhatArrowFunctionReturnsItemsComesOutMap\UsersMapUUNameFirst;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/WhatArrowFunctionReturnsItemsComesOutMap/UsersMapUUNameFirst/index.html.twig', ['items' => [$_GET['untrusted']], 'users' => [new User(\is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]]);
