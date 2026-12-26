<?php // Escaping with a builtin strategy removes the taints of HTML and quotes | e(strategy = 'html')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyRemovesTaintsHTML\EStrategyHtml;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyRemovesTaintsHTML/EStrategyHtml/index.html.twig', ['untrusted' => $_GET['untrusted']]);
