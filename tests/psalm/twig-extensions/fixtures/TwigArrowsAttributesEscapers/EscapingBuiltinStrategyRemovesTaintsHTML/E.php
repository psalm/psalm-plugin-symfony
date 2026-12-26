<?php // Escaping with a builtin strategy removes the taints of HTML and quotes | e

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyRemovesTaintsHTML\E;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyRemovesTaintsHTML/E/index.html.twig', ['untrusted' => $_GET['untrusted']]);
