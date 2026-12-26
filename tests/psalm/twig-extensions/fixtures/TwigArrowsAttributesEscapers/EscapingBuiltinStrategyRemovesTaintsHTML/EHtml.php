<?php // Escaping with a builtin strategy removes the taints of HTML and quotes | e('html')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyRemovesTaintsHTML\EHtml;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyRemovesTaintsHTML/EHtml/index.html.twig', ['untrusted' => $_GET['untrusted']]);
