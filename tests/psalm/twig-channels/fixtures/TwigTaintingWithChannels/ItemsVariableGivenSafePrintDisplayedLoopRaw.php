<?php // The items of a variable given safe to print are displayed in a loop with only the raw filter by an included template

namespace TwigTaintingWithChannels\ItemsVariableGivenSafePrintDisplayedLoopRaw;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/ItemsVariableGivenSafePrintDisplayedLoopRaw/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
