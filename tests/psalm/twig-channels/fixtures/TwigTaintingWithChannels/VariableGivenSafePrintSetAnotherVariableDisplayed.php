<?php // A variable given safe to print, set to another variable, is displayed with only the raw filter by an included template

namespace TwigTaintingWithChannels\VariableGivenSafePrintSetAnotherVariableDisplayed;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
render_view('TwigTaintingWithChannels/VariableGivenSafePrintSetAnotherVariableDisplayed/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
