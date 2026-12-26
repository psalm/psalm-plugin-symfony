<?php // Escaping with a builtin strategy keeps the taints it does not encode | untrusted|e('url')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyKeepsTaintsNotEncode\UntrustedEUrl;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyKeepsTaintsNotEncode/UntrustedEUrl/index.html.twig', ['untrusted' => $_GET['untrusted']]);
