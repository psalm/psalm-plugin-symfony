<?php // The tainted attribute of a variable given safe to print, given to an included template with `with`, is displayed with only the raw filter

namespace TwigTaintingWithChannels\TaintedAttributeVariableGivenSafePrintGiven;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/TaintedAttributeVariableGivenSafePrintGiven/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
