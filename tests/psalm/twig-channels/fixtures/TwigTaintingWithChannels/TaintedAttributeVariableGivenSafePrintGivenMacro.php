<?php // The tainted attribute of a variable given safe to print, given to a macro, is displayed with only the raw filter by the macro

namespace TwigTaintingWithChannels\TaintedAttributeVariableGivenSafePrintGivenMacro;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/TaintedAttributeVariableGivenSafePrintGivenMacro/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
