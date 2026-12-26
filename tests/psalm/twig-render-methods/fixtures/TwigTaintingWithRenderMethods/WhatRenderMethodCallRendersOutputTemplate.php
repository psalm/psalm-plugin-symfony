<?php // What a render method call renders is only the output of the template it names

namespace TwigTaintingWithRenderMethods\WhatRenderMethodCallRendersOutputTemplate;

$untrusted = $_GET['untrusted'];
$renderer = new \Renderer();
$renderer->render('TwigTaintingWithRenderMethods/WhatRenderMethodCallRendersOutputTemplate/raw.html.twig', ['untrusted' => $untrusted]);
echo $renderer->render('TwigTaintingWithRenderMethods/WhatRenderMethodCallRendersOutputTemplate/escaped.html.twig', ['untrusted' => $untrusted]);
