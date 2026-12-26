<?php // Escaping with a custom strategy goes through the PHP callable of its escaper | 'App\Escaper::passThrough'

namespace TwigArrowsAttributesEscapers\EscapingCustomStrategyGoesThroughPHPCallable\AppEscaperPassThrough;

use Twig\Runtime\EscaperRuntime;

twig()->getRuntime(EscaperRuntime::class)->setEscaper('csv', 'TwigArrowsAttributesEscapers\EscapingCustomStrategyGoesThroughPHPCallable\AppEscaperPassThrough\Escaper::passThrough60');
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/EscapingCustomStrategyGoesThroughPHPCallable/AppEscaperPassThrough/index.html.twig', ['untrusted' => $_GET['untrusted']]);
