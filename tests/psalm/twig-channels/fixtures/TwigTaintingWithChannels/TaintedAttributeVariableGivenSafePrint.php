<?php // The tainted attribute of a variable given safe to print is displayed with only the raw filter

namespace TwigTaintingWithChannels\TaintedAttributeVariableGivenSafePrint;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/TaintedAttributeVariableGivenSafePrint/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
