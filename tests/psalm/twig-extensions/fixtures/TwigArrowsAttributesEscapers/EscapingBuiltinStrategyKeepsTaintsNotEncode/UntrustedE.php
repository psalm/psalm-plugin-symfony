<?php // Escaping with a builtin strategy keeps the taints it does not encode | untrusted|e

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyKeepsTaintsNotEncode\UntrustedE;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyKeepsTaintsNotEncode/UntrustedE/index.html.twig', ['untrusted' => $_GET['untrusted']]);
