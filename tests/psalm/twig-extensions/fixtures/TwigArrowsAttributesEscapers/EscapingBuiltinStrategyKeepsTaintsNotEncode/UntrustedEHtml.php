<?php // Escaping with a builtin strategy keeps the taints it does not encode | untrusted|e('html')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyKeepsTaintsNotEncode\UntrustedEHtml;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyKeepsTaintsNotEncode/UntrustedEHtml/index.html.twig', ['untrusted' => $_GET['untrusted']]);
