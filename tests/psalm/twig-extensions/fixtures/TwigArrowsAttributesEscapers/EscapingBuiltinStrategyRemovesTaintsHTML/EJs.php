<?php // Escaping with a builtin strategy removes the taints of HTML and quotes | e('js')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyRemovesTaintsHTML\EJs;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyRemovesTaintsHTML/EJs/index.html.twig', ['untrusted' => $_GET['untrusted']]);
