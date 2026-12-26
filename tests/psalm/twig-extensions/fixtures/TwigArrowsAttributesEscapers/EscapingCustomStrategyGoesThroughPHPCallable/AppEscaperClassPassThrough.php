<?php // Escaping with a custom strategy goes through the PHP callable of its escaper | [App\Escaper::class, 'passThrough']

namespace TwigArrowsAttributesEscapers\EscapingCustomStrategyGoesThroughPHPCallable\AppEscaperClassPassThrough;

use Twig\Runtime\EscaperRuntime;

twig()->getRuntime(EscaperRuntime::class)->setEscaper('csv', [Escaper::class, 'passThrough59']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/EscapingCustomStrategyGoesThroughPHPCallable/AppEscaperClassPassThrough/index.html.twig', ['untrusted' => $_GET['untrusted']]);
