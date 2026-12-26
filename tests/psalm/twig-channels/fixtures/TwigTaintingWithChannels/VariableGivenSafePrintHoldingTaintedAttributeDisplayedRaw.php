<?php // A variable given safe to print, holding a tainted attribute, is displayed with only the raw filter by an included template

namespace TwigTaintingWithChannels\VariableGivenSafePrintHoldingTaintedAttributeDisplayedRaw;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
render_view('TwigTaintingWithChannels/VariableGivenSafePrintHoldingTaintedAttributeDisplayedRaw/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
