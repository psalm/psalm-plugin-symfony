<?php // A variable given safe to print, given to a macro, is displayed with only the raw filter by the macro

namespace TwigTaintingWithChannels\VariableGivenSafePrintGivenMacroDisplayedRaw;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
render_view('TwigTaintingWithChannels/VariableGivenSafePrintGivenMacroDisplayedRaw/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
