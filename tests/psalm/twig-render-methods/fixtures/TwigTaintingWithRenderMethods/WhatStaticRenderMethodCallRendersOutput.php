<?php // What a static render method call renders is only the output of the template it names

namespace TwigTaintingWithRenderMethods\WhatStaticRenderMethodCallRendersOutput;

$untrusted = $_GET['untrusted'];
\ImpureStaticRenderer::fetch(__DIR__, 'TwigTaintingWithRenderMethods/WhatStaticRenderMethodCallRendersOutput/raw.html.twig', ['untrusted' => $untrusted]);
echo \ImpureStaticRenderer::fetch(__DIR__, 'TwigTaintingWithRenderMethods/WhatStaticRenderMethodCallRendersOutput/escaped.html.twig', ['untrusted' => $untrusted]);
