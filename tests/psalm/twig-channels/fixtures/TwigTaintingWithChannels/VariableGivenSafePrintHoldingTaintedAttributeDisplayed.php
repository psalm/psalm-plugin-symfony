<?php // A variable given safe to print, holding a tainted attribute, is displayed with only the raw filter through another variable

namespace TwigTaintingWithChannels\VariableGivenSafePrintHoldingTaintedAttributeDisplayed;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
render_view('TwigTaintingWithChannels/VariableGivenSafePrintHoldingTaintedAttributeDisplayed/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
