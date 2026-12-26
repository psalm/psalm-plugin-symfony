<?php // A variable given safe to print, given to an included template with `with`, is displayed with only the raw filter

namespace TwigTaintingWithChannels\VariableGivenSafePrintGivenIncludedTemplate;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
render_view('TwigTaintingWithChannels/VariableGivenSafePrintGivenIncludedTemplate/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
