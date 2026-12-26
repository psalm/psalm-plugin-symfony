<?php // The tainted attribute of a variable given safe to print is displayed with only the raw filter through another variable

namespace TwigTaintingWithChannels\TaintedAttributeVariableGivenSafePrintDisplayed;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/TaintedAttributeVariableGivenSafePrintDisplayed/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
