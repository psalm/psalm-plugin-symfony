<?php // A variable given safe to print, holding a tainted attribute, goes through a filter and is displayed with only the raw filter

namespace TwigTaintingWithChannels\VariableGivenSafePrintHoldingTaintedAttributeGoes;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/VariableGivenSafePrintHoldingTaintedAttributeGoes/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
