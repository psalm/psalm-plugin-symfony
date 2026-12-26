<?php // The items of a variable given safe to print are displayed in a loop over another variable with only the raw filter

namespace TwigTaintingWithChannels\ItemsVariableGivenSafePrintDisplayedLoopOver;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
render_view('TwigTaintingWithChannels/ItemsVariableGivenSafePrintDisplayedLoopOver/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
