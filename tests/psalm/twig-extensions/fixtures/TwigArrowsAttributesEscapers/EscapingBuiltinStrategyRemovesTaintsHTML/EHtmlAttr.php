<?php // Escaping with a builtin strategy removes the taints of HTML and quotes | e('html_attr')

namespace TwigArrowsAttributesEscapers\EscapingBuiltinStrategyRemovesTaintsHTML\EHtmlAttr;

echo twig()->render('TwigArrowsAttributesEscapers/EscapingBuiltinStrategyRemovesTaintsHTML/EHtmlAttr/index.html.twig', ['untrusted' => $_GET['untrusted']]);
