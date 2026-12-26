<?php // Escaping with a builtin strategy keeps the taints it does not encode | untrusted|e('js')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyKeepsTaintsNotEncode\UntrustedEJs;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyKeepsTaintsNotEncode/UntrustedEJs/index.html.twig', ['untrusted' => $_GET['untrusted']]);
