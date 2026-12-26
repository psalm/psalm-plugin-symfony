<?php // Escaping with a builtin strategy removes the taints of HTML and quotes | escape

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyRemovesTaintsHTML\Escape;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyRemovesTaintsHTML/Escape/index.html.twig', ['untrusted' => $_GET['untrusted']]);
