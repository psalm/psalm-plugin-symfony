<?php // The tainted attribute of a variable given safe to print, given to an included template with `with` and `only`, is displayed with only the raw filter

namespace TwigTaintingWithChannels\TaintedAttributeVariableGivenSafePrintGivenIncluded;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/TaintedAttributeVariableGivenSafePrintGivenIncluded/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
