<?php // Escaping with a builtin strategy removes the taints of HTML and quotes | e('url')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyRemovesTaintsHTML\EUrl;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyRemovesTaintsHTML/EUrl/index.html.twig', ['untrusted' => $_GET['untrusted']]);
