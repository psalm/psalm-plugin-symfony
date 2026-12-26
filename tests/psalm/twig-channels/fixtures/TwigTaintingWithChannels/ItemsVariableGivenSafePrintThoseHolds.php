<?php // The items of a variable given safe to print, which are those it holds, are displayed in a loop with only the raw filter

namespace TwigTaintingWithChannels\ItemsVariableGivenSafePrintThoseHolds;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/ItemsVariableGivenSafePrintThoseHolds/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
