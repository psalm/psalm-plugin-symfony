<?php // A variable given safe to print, holding a tainted attribute, is displayed with only the raw filter

namespace TwigTaintingWithChannels\VariableGivenSafePrintHoldingTaintedAttribute;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
render_view('TwigTaintingWithChannels/VariableGivenSafePrintHoldingTaintedAttribute/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
