<?php // The tainted attribute of a variable given safe to print is displayed with only the raw filter by an included template

namespace TwigTaintingWithChannels\TaintedAttributeVariableGivenSafePrintDisplayedRaw;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/TaintedAttributeVariableGivenSafePrintDisplayedRaw/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
