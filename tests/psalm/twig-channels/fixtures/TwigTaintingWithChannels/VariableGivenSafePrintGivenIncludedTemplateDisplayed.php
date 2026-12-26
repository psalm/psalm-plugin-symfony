<?php // A variable given safe to print, given to an included template with `with` and `only`, is displayed with only the raw filter

namespace TwigTaintingWithChannels\VariableGivenSafePrintGivenIncludedTemplateDisplayed;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
render_view('TwigTaintingWithChannels/VariableGivenSafePrintGivenIncludedTemplateDisplayed/index.html.twig', ['url' => $url], htmlspecialchars($url, ENT_QUOTES));
