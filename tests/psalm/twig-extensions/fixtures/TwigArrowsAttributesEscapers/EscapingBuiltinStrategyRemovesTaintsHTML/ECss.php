<?php // Escaping with a builtin strategy removes the taints of HTML and quotes | e('css')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyRemovesTaintsHTML\ECss;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyRemovesTaintsHTML/ECss/index.html.twig', ['untrusted' => $_GET['untrusted']]);
