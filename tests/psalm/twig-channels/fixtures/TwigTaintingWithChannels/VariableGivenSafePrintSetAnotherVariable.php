<?php // A variable given safe to print, set to another variable in a condition, is displayed with only the raw filter

namespace TwigTaintingWithChannels\VariableGivenSafePrintSetAnotherVariable;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
render_view('TwigTaintingWithChannels/VariableGivenSafePrintSetAnotherVariable/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
